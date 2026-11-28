<?php
declare(strict_types=1);

function handle_post(): never {
    check_csrf();
    $action=request('action',35);
    if(in_array($action,['carrito_agregar','carrito_actualizar','carrito_eliminar','pedido_confirmar'],true)) {
        handle_commerce_post();
    }
    if ($action === 'login') {
        $email=request('correo',150); $password=(string)($_POST['password'] ?? '');
        try {
            $u=select_one('SELECT id_usuario,password_hash FROM usuarios WHERE correo=? AND activo=1',[$email]);
            if ($u && password_verify($password, $u['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['usuario']=['id'=>(int)$u['id_usuario']];
                $_SESSION['csrf']=bin2hex(random_bytes(32));
                flash('¡Bienvenido al sistema!'); go('dashboard');
            }
            flash('Correo o contraseña incorrectos.', 'error'); go('login');
        } catch (PDOException $e) { flash('No es posible conectar con la base de datos. Revisa config.php y la importación SQL.', 'error'); go('login'); }
    }
    if ($action === 'logout') {
        $_SESSION=[]; session_regenerate_id(true);
        flash('Sesión cerrada correctamente.'); go('login');
    }
    if (!logged()) go('login');
    try {
        switch($action) {
            case 'cliente_guardar':
                require_roles(['Administrador','Recepcionista']);
                $id=positive('id'); $nombre=request('nombre',120); must($nombre,'nombre');
                $correo=request('correo',150); if($correo!=='' && !filter_var($correo,FILTER_VALIDATE_EMAIL)) throw new DomainException('Correo electrónico inválido.');
                $p=[$nombre,request('telefono',30),$correo,request('direccion',255),request('fecha_registro',10),(int)(request('activo')==='1')];
                valid_date($p[4],'registro');
                if ($id) { $p[]=$id;run_sql('UPDATE clientes SET nombre=?, telefono=?, correo=?, direccion=?, fecha_registro=?, activo=? WHERE id_cliente=?',$p); }
                else run_sql('INSERT INTO clientes (nombre, telefono, correo, direccion, fecha_registro, activo) VALUES (?,?,?,?,?,?)',$p);
                flash($id?'Cliente actualizado.':'Cliente registrado.');go('clientes');
            case 'mascota_guardar':
                require_roles(['Administrador','Recepcionista']);
                $id=positive('id'); $cliente=positive('id_cliente'); if(!$cliente || !select_one('SELECT id_cliente FROM clientes WHERE id_cliente=?',[$cliente])) throw new DomainException('Selecciona un cliente existente.');
                $nombre=request('nombre',100);must($nombre,'nombre de la mascota');
                $especie=request('especie',40);must($especie,'especie');
                $sexo=request('sexo',15);if(!in_array($sexo,['Macho','Hembra'],true)) throw new DomainException('Selecciona el sexo.');
                $born=request('fecha_nacimiento',10);if($born!=='')valid_date($born,'nacimiento');
                $p=[$cliente,$nombre,$especie,request('raza',70),$sexo,$born?:null,(int)(request('activo')==='1')];
                if($id){$p[]=$id;run_sql('UPDATE mascotas SET id_cliente=?,nombre=?,especie=?,raza=?,sexo=?,fecha_nacimiento=?,activo=? WHERE id_mascota=?',$p);}
                else run_sql('INSERT INTO mascotas (id_cliente,nombre,especie,raza,sexo,fecha_nacimiento,activo) VALUES (?,?,?,?,?,?,?)',$p);
                flash($id?'Mascota actualizada.':'Mascota registrada.');go('mascotas');
            case 'cita_guardar':
                require_roles(['Administrador','Recepcionista','Veterinario']);
                $id=positive('id');$mascota=positive('id_mascota');$vet=positive('id_veterinario');
                $fecha=request('fecha_cita',16);valid_date($fecha,'cita',true);
                $motivo=request('motivo',255);must($motivo,'motivo');
                $estado=request('estado',25);if(!in_array($estado,['Pendiente','Confirmada','Atendida','Cancelada','No asistió'],true))throw new DomainException('Estado inválido.');
                $p=[$mascota,$vet,str_replace('T',' ',$fecha).':00',$motivo,$estado,request('observaciones',1500)];
                $connection=db();
                $connection->beginTransaction();
                try {
                    // El historial también bloquea la cita antes de comprobar la mascota.
                    $current=$id ? select_one('SELECT id_mascota,id_veterinario FROM citas WHERE id_cita=? FOR UPDATE',[$id]) : null;
                    if ($id && !$current) throw new DomainException('La cita ya no existe.');
                    if (!$current || $mascota!==(int)$current['id_mascota']) {
                        if (!select_one('SELECT id_mascota FROM mascotas WHERE id_mascota=? AND activo=1',[$mascota])) {
                            throw new DomainException('Selecciona una mascota activa.');
                        }
                        if ($id && select_one('SELECT id_historial FROM historial_clinico WHERE id_cita=? AND id_mascota<>? LIMIT 1 FOR UPDATE',[$id,$mascota])) {
                            throw new DomainException('La cita está vinculada a una atención clínica de otra mascota.');
                        }
                    }
                    if ((!$current || $vet!==(int)$current['id_veterinario']) && !select_one('SELECT u.id_usuario FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol WHERE u.id_usuario=? AND r.nombre="Veterinario" AND u.activo=1',[$vet])) {
                        throw new DomainException('Selecciona un veterinario activo.');
                    }
                    if ($id) {
                        $p[]=$id;
                        run_sql('UPDATE citas SET id_mascota=?, id_veterinario=?, fecha_cita=?,motivo=?,estado=?,observaciones=? WHERE id_cita=?',$p);
                    } else {
                        run_sql('INSERT INTO citas (id_mascota,id_veterinario,fecha_cita,motivo,estado,observaciones) VALUES (?,?,?,?,?,?)',$p);
                    }
                    $connection->commit();
                } finally {
                    if ($connection->inTransaction()) $connection->rollBack();
                }
                flash($id?'Cita actualizada.':'Cita registrada.');go('citas');
            case 'historia_guardar':
                require_roles(['Administrador','Veterinario']);
                $id=positive('id');$mascota=positive('id_mascota');$cita=positive('id_cita');
                $vet=positive('id_veterinario');
                $fecha=request('fecha_atencion',10);valid_date($fecha,'atención');
                $diag=request('diagnostico',2000);$trat=request('tratamiento',2000);must($diag,'diagnóstico');must($trat,'tratamiento');
                $peso=request('peso_kg',12);
                if ($peso!=='' && (!is_numeric($peso) || (float)$peso<0 || (float)$peso>1000))throw new DomainException('Peso inválido.');
                $p=[$mascota,$cita?:null,$vet,$fecha,$peso===''?null:(float)$peso,$diag,$trat,request('observaciones',2000)];
                $connection=db();
                $connection->beginTransaction();
                try {
                    if ($cita) {
                        $linked=select_one('SELECT id_mascota FROM citas WHERE id_cita=? FOR UPDATE',[$cita]);
                        if (!$linked || (int)$linked['id_mascota']!==$mascota) throw new DomainException('La cita no corresponde a la mascota.');
                    }
                    $current=$id ? select_one('SELECT id_mascota,id_veterinario FROM historial_clinico WHERE id_historial=? FOR UPDATE',[$id]) : null;
                    if ($id && !$current) throw new DomainException('La atención clínica ya no existe.');
                    if ((!$current || $mascota!==(int)$current['id_mascota']) && !select_one('SELECT id_mascota FROM mascotas WHERE id_mascota=? AND activo=1',[$mascota])) {
                        throw new DomainException('Selecciona una mascota activa.');
                    }
                    if ((!$current || $vet!==(int)$current['id_veterinario']) && !select_one('SELECT u.id_usuario FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol WHERE u.id_usuario=? AND r.nombre="Veterinario" AND u.activo=1',[$vet])) {
                        throw new DomainException('Selecciona un veterinario activo.');
                    }
                    if ($id) {
                        $p[]=$id;
                        run_sql('UPDATE historial_clinico SET id_mascota=?,id_cita=?,id_veterinario=?,fecha_atencion=?,peso_kg=?,diagnostico=?,tratamiento=?,observaciones=? WHERE id_historial=?',$p);
                    } else {
                        run_sql('INSERT INTO historial_clinico (id_mascota,id_cita,id_veterinario,fecha_atencion,peso_kg,diagnostico,tratamiento,observaciones) VALUES (?,?,?,?,?,?,?,?)',$p);
                    }
                    $connection->commit();
                } finally {
                    if ($connection->inTransaction()) $connection->rollBack();
                }
                flash($id?'Historial actualizado.':'Atención registrada.');go('historial');
            case 'historia_eliminar':
                require_roles(['Administrador']);
                $id=positive('id');if(!$id) throw new DomainException('Registro inválido.');
                run_sql('DELETE FROM historial_clinico WHERE id_historial=?',[$id]);flash('Registro clínico eliminado.');go('historial');
            case 'usuario_guardar':
                require_roles(['Administrador']);
                $id=positive('id');$nombre=request('nombre',100);$correo=request('correo',150);
                must($nombre,'nombre');if(!filter_var($correo,FILTER_VALIDATE_EMAIL))throw new DomainException('Correo inválido.');
                $id_rol=positive('id_rol');
                $selectedRole=select_one('SELECT nombre FROM roles WHERE id_rol=?',[$id_rol]);
                if(!$selectedRole)throw new DomainException('Rol inválido.');
                $activo=(int)(request('activo')==='1');
                $pass=$_POST['password']??'';
                if(!is_string($pass))throw new DomainException('Contraseña inválida.');
                $hash=null;
                if(!$id || $pass!==''){
                    if(strlen($pass)<10)throw new DomainException('La contraseña requiere al menos 10 caracteres.');
                    if(strlen($pass)>72 || str_contains($pass,"\0"))throw new DomainException('La contraseña es demasiado larga o contiene caracteres no válidos.');
                    $hash=password_hash($pass,PASSWORD_DEFAULT);
                }
                if($id){
                    if($id===(int)actor()['id'] && (!$activo || $selectedRole['nombre']!=='Administrador'))throw new DomainException('No puedes desactivar tu cuenta ni retirarte el rol de administrador.');
                    run_sql('UPDATE usuarios SET nombre=?,correo=?,id_rol=?,activo=?,password_hash=COALESCE(?,password_hash) WHERE id_usuario=?',[$nombre,$correo,$id_rol,$activo,$hash,$id]);
                }else{
                    run_sql('INSERT INTO usuarios (id_rol,nombre,correo,password_hash,activo) VALUES (?,?,?,?,?)',[$id_rol,$nombre,$correo,$hash,$activo]);
                }
                flash($id?'Usuario actualizado.':'Usuario creado.');go('usuarios');
            default: throw new DomainException('Operación no reconocida.');
        }
    }catch(DomainException $e){flash($e->getMessage(),'error');go(match($action){'cliente_guardar'=>'clientes','mascota_guardar'=>'mascotas','cita_guardar'=>'citas','historia_guardar','historia_eliminar'=>'historial','usuario_guardar'=>'usuarios',default=>'dashboard'});}
    catch(PDOException $e){error_log($e->getMessage());flash('No se pudo guardar el registro. Revisa valores repetidos o relaciones entre tablas.','error');go('dashboard');}
}
