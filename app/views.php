<?php
declare(strict_types=1);

function menu_items(): array {
    return [
       ['dashboard','▦','Inicio'], ['clientes','♧','Clientes'], ['mascotas','♡','Mascotas'],
       ['citas','◷','Citas'], ['historial','✚','Historial clínico'], ['usuarios','♙','Usuarios y roles'],
       ['catalogo','◇','Tienda y pedidos']
    ];
}
function page_title(string $page): string {
    return [
       'dashboard'=>'Panel general','clientes'=>'Clientes','mascotas'=>'Mascotas',
       'citas'=>'Agenda de citas','historial'=>'Historial clínico','usuarios'=>'Usuarios y roles'
    ][$page]??'Veterinaria';
}
function page_intro(string $page): string {
    return [
      'dashboard'=>'Visión general de las operaciones de la clínica.',
      'clientes'=>'Consulta, registra y actualiza los propietarios de mascotas.',
      'mascotas'=>'Control de pacientes veterinarios y sus propietarios.',
      'citas'=>'Programa y consulta las citas con los profesionales.',
      'historial'=>'Registra diagnósticos, tratamientos y seguimiento clínico.',
      'usuarios'=>'Administra al personal y los permisos por rol.',
    ][$page]??'';
}
function start_layout(string $page): void {
    $title=page_title($page);$user=actor();
    echo '<!doctype html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>'.e($title).' · Garras y Huellas</title><link rel="stylesheet" href="assets/styles.css"><script src="assets/app.js" defer></script></head><body>';
    echo '<div class="app-shell"><aside class="sidebar"><a class="brand" href="'.qs('dashboard').'"><span class="brand-logo">✚</span><span><strong>Garras &amp; Huellas</strong><small>GESTIÓN VETERINARIA</small></span></a><div class="demo-tag">● Entorno académico · Datos simulados</div><div class="nav-label">MENÚ PRINCIPAL</div><nav class="nav">';
    foreach(menu_items() as [$slug,$symbol,$name]) {
       if($slug==='usuarios' && !allowed(['Administrador']))continue;
       echo '<a class="nav-link '.($slug===$page?'active':'').'" href="'.qs($slug).'"><span class="nav-icon">'.e($symbol).'</span>'.e($name).'</a>';
    }
    echo '</nav><div class="sidebar-bottom"><span class="circle-dot"></span> Sistema disponible<br><small>Versión académica 2026</small></div></aside>';
    echo '<main class="main"><header class="topbar"><button id="menu-toggle" class="menu-toggle" type="button" aria-label="Abrir menú">☰</button><span class="breadcrumb">Clínica Veterinaria <span class="subtle">/</span> '.e($title).'</span><div class="userbar"><span class="avatar">'.e(cut($user['nombre'],1)).'</span><span class="user-identity"><b>'.e($user['nombre']).'</b><small>'.e($user['rol']).'</small></span><form method="post" class="inline">'.csrf_field().'<input type="hidden" name="action" value="logout"><button class="logout" type="submit" title="Cerrar sesión">↪ Salir</button></form></div></header>';
    echo '<div class="page-content"><div class="heading"><div><div class="eyebrow">GESTIÓN CLÍNICA</div><h1>'.e($title).'</h1><p>'.e(page_intro($page)).'</p></div><span class="date-badge">◷ '.date('d/m/Y').'</span></div>';
    if(isset($_SESSION['flash'])) {$f=$_SESSION['flash'];unset($_SESSION['flash']);echo '<div class="alert '.($f['type']==='error'?'alert-error':'alert-success').'">'.e($f['message']).'</div>';}
}
function end_layout(): void { echo '<footer class="footer">Clínica Veterinaria Garras y Huellas · Sistema académico · Los datos iniciales son ficticios.</footer></div></main></div></body></html>'; }
function render_login(): void {
    $flash=$_SESSION['flash']??null;unset($_SESSION['flash']);
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ingresar · Garras y Huellas</title><link rel="stylesheet" href="assets/styles.css"></head><body class="login-body"><div class="login-wrap"><div class="login-cover"><div class="cover-mark">✚</div><div class="cover-content"><span class="cover-eyebrow">CLÍNICA VETERINARIA</span><h1>Cuidamos a quienes llenan tu vida de huellas.</h1><p>Un espacio para administrar cada cita, cada paciente y cada atención con cariño y organización.</p><div class="cover-features"><span>✦ Pacientes</span><span>✦ Agenda</span><span>✦ Historial clínico</span></div></div></div><div class="login-panel"><div class="login-mobile-brand">✚ Garras &amp; Huellas</div><div class="login-form-wrap"><div class="eyebrow">BIENVENIDO DE NUEVO</div><h2>Iniciar sesión</h2><p>Ingresa con tu cuenta de personal autorizado.</p>';
    if($flash)echo '<div class="alert '.($flash['type']==='error'?'alert-error':'alert-success').'">'.e($flash['message']).'</div>';
    echo '<form method="post" class="login-form">'.csrf_field().'<input type="hidden" name="action" value="login"><label>Correo electrónico<input name="correo" type="email" required autocomplete="username"></label><label>Contraseña<input name="password" type="password" required placeholder="Tu contraseña" autocomplete="current-password"></label><button class="btn btn-primary full" type="submit">Ingresar al sistema</button></form><div class="login-hint">Acceso exclusivo del personal autorizado.<br><a href="'.qs('catalogo').'">Visitar la tienda de mascotas</a></div><div class="login-small">Proyecto de Programación 4 · Reconstituido para análisis BI</div></div></div></div></body></html>';
}
function field(string $name,string $label,mixed $val='',string $type='text',bool $required=false,array $choices=[],string $hint=''): void {
    $req=$required?' required':'';
    echo '<label class="form-field"><span>'.e($label).($required?' <em>*</em>':'').'</span>';
    if($type==='select'){
        echo '<select name="'.e($name).'"'.$req.'><option value="">Seleccionar...</option>';
        foreach($choices as $key=>$name_display){echo '<option value="'.e($key).'"'.((string)$key===(string)$val?' selected':'').'>'.e($name_display).'</option>';}
        echo '</select>';
    }elseif($type==='textarea'){
        echo '<textarea name="'.e($name).'" rows="3"'.$req.'>'.e($val).'</textarea>';
    }else{
        echo '<input type="'.e($type).'" name="'.e($name).'" value="'.e($val).'"'.($type==='number'?' min="0" step="0.1"':'').$req.'>'.($hint!==''?'<small>'.e($hint).'</small>':'');
    }
    echo '</label>';
}
function save_start(string $action,int $id=0): void {
    echo '<form method="post" class="record-form">'.csrf_field().'<input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="id" value="'.$id.'">';
}
function save_end(string $page,bool $editing): void {
    echo '<div class="form-actions"><button class="btn btn-primary" type="submit">'.($editing?'✓ Guardar cambios':'+ Registrar').'</button>';
    if($editing)echo '<a class="btn btn-outline" href="'.qs($page).'">Cancelar</a>';
    echo '</div></form>';
}
function searchbar(string $page): void {
    echo '<form class="table-search" method="get"><input type="hidden" name="page" value="'.e($page).'"><input name="q" placeholder="⌕ Buscar registros..." value="'.e($_GET['q']??'').'"><button class="btn btn-outline" type="submit">Buscar</button></form>';
}
function actions_column(string $page,int $id): string {
    return '<a class="table-edit" href="'.qs($page,['edit'=>$id]).'">Editar ↗</a>';
}
function table_block(string $heading,array $labels,array $rows,string $page,string $primary,string $subheading='',bool $canEdit=true): void {
    echo '<section class="panel table-panel"><div class="panel-title"><div><h2>'.e($heading).'</h2><p>'.e($subheading).'</p></div><span class="table-count">'.count($rows).' registros visibles</span></div>';
    searchbar($page);
    echo '<div class="table-scroll"><table><thead><tr>';
    foreach($labels as $label)echo '<th>'.e($label).'</th>';
    if($canEdit)echo '<th>Acciones</th>';
    echo '</tr></thead><tbody>';
    if(!$rows)echo '<tr><td colspan="'.(count($labels)+(int)$canEdit).'" class="empty">No se encontraron registros.</td></tr>';
    foreach($rows as $row){
        echo '<tr>';
        foreach(array_keys($labels) as $key){
            $v=$row[$key]??'';
            if($key==='estado' || $key==='estado_cita')echo '<td><span class="chip '.status_class((string)$v).'">'.e($v).'</span></td>';
            elseif($key==='activo')echo '<td><span class="chip '.((int)$v===1?'good':'bad').'">'.((int)$v===1?'Activo':'Inactivo').'</span></td>';
            else echo '<td>'.e($v).'</td>';
        }
        if($canEdit)echo '<td>'.actions_column($page,(int)$row[$primary]).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div></section>';
}
function list_clients(int $currentId=0): array {
    return select_all('SELECT id_cliente,nombre FROM clientes WHERE activo=1 OR id_cliente=? ORDER BY nombre',[$currentId]);
}
function list_pets(int $currentId=0): array {
    return select_all('SELECT m.id_mascota,CONCAT(m.nombre," · ",c.nombre) AS etiqueta FROM mascotas m JOIN clientes c ON c.id_cliente=m.id_cliente WHERE m.activo=1 OR m.id_mascota=? ORDER BY m.nombre',[$currentId]);
}
function list_vets(int $currentId=0): array {
    return select_all('SELECT u.id_usuario,u.nombre FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol WHERE (r.nombre="Veterinario" AND u.activo=1) OR u.id_usuario=? ORDER BY u.nombre',[$currentId]);
}
function choices(array $rows,string $id,string $value): array { $m=[];foreach($rows as $r)$m[$r[$id]]=$r[$value];return $m; }
function query_search(): string {return '%' . trim(cut((string)($_GET['q']??''),100)) . '%';}
function edit_row(string $table,string $key): ?array {
    $allowed=['clientes'=>'id_cliente','mascotas'=>'id_mascota','citas'=>'id_cita','historial_clinico'=>'id_historial','usuarios'=>'id_usuario'];
    if(!isset($allowed[$table])||$allowed[$table]!==$key)throw new LogicException('Acceso inválido');
    $id=max(0,(int)($_GET['edit']??0));
    return $id?select_one('SELECT * FROM '.$table.' WHERE '.$key.'=?',[$id]):null;
}
function render_dashboard(): void {
    $clients=total('clientes');$pets=total('mascotas');$citas=total('citas');$hist=total('historial_clinico');
    $done=(int)(select_one('SELECT COUNT(*) AS n FROM citas WHERE estado="Atendida"')['n']??0);
    $rate=$citas?round($done/$citas*100,1):0;
    $cancel=(int)(select_one('SELECT COUNT(*) AS n FROM citas WHERE estado="Cancelada"')['n']??0);
    $rows=select_all('SELECT estado,COUNT(*) AS total FROM citas GROUP BY estado ORDER BY total DESC');
    $monthly=select_all('SELECT DATE_FORMAT(fecha_cita,"%Y-%m") AS mes, COUNT(*) AS total FROM citas GROUP BY DATE_FORMAT(fecha_cita,"%Y-%m") ORDER BY mes');
    $next=select_all('SELECT c.fecha_cita,m.nombre AS mascota,cl.nombre AS cliente,c.estado,u.nombre AS veterinario FROM citas c JOIN mascotas m ON m.id_mascota=c.id_mascota JOIN clientes cl ON cl.id_cliente=m.id_cliente JOIN usuarios u ON u.id_usuario=c.id_veterinario WHERE c.fecha_cita>=NOW() AND c.estado IN ("Pendiente","Confirmada") ORDER BY c.fecha_cita LIMIT 7');
    echo '<div class="welcome"><div><span class="eyebrow">BUEN DÍA · GARRAS Y HUELLAS</span><h2>Tu clínica, en buenas manos <span>✦</span></h2><p>Resumen de los datos registrados en el sistema.</p></div><div class="welcome-paw">✚</div></div>';
    echo '<div class="stat-grid">';
    foreach([
      ['Clientes registrados',$clients,'♧','violet','Propietarios'],['Mascotas registradas',$pets,'♡','blue','Pacientes'],['Citas registradas',$citas,'◷','amber','Total de eventos'],['Citas atendidas',$done,'✓','green',"Tasa: $rate %"]
    ] as $x){echo '<div class="stat-card"><div class="stat-top"><span>'.e($x[0]).'</span><span class="stat-icon '.e($x[3]).'">'.e($x[2]).'</span></div><strong>'.number_format((float)$x[1],0,',','.').'</strong><small>'.e($x[4]).'</small></div>';}
    echo '</div><div class="dash-grid"><section class="panel"><div class="panel-title"><div><h2>Citas por mes</h2><p>Evolución del número de citas</p></div><span class="panel-icon">◷</span></div><div class="bar-chart">';
    $max=1;foreach($monthly as $month)$max=max($max,(int)$month['total']);
    foreach($monthly as $month){$height=max(8,round((int)$month['total']/$max*100));echo '<div class="bar-column"><span class="bar-num">'.(int)$month['total'].'</span><div class="bar-track"><div class="bar" style="height:'.$height.'%"></div></div><small>'.e(substr($month['mes'],5,2)).'/'.e(substr($month['mes'],2,2)).'</small></div>';}
    echo '</div></section><section class="panel"><div class="panel-title"><div><h2>Estado de las citas</h2><p>Distribución de la agenda</p></div><span class="panel-icon">◌</span></div><div class="status-chart">';
    $max=1;foreach($rows as $r)$max=max($max,(int)$r['total']);
    foreach($rows as $r){$percentage=round((int)$r['total']/$max*100); echo '<div class="status-line"><div class="status-line-label"><span>'.e($r['estado']).'</span><b>'.(int)$r['total'].'</b></div><div class="progress"><div class="progress-bar '.status_class($r['estado']).'" style="width:'.$percentage.'%"></div></div></div>';}
    echo '</div><p class="graph-foot">'.e($hist).' atenciones en historial · '.e($cancel).' citas canceladas</p></section></div>';
    echo '<section class="panel table-panel"><div class="panel-title"><div><h2>Próximas citas</h2><p>Agenda pendiente y confirmada desde hoy</p></div><a class="btn btn-outline" href="'.qs('citas').'">Ver todas →</a></div><div class="table-scroll"><table><thead><tr><th>Fecha y hora</th><th>Mascota</th><th>Cliente</th><th>Veterinario</th><th>Estado</th></tr></thead><tbody>';
    if(!$next) echo '<tr><td class="empty" colspan="5">No hay próximas citas programadas.</td></tr>';
    foreach($next as $a)echo '<tr><td>'.e($a['fecha_cita']).'</td><td><b>'.e($a['mascota']).'</b></td><td>'.e($a['cliente']).'</td><td>'.e($a['veterinario']).'</td><td><span class="chip '.status_class($a['estado']).'">'.e($a['estado']).'</span></td></tr>';
    echo '</tbody></table></div></section><div class="info-note">ⓘ Datos de demostración. Los indicadores son descriptivos y no deben interpretarse como resultados reales de una clínica.</div>';
}
function render_clientes(): void {
    $editing=edit_row('clientes','id_cliente');$can=allowed(['Administrador','Recepcionista']);
    echo '<div class="record-layout '.(!$can?'wide':'').'">';
    if($can){echo '<section class="panel form-panel"><div class="panel-title"><div><h2>'.($editing?'Editar cliente':'Nuevo cliente').'</h2><p>Datos del propietario</p></div></div>';
        save_start('cliente_guardar',(int)($editing['id_cliente']??0));
        field('nombre','Nombre completo',$editing['nombre']??'','text',true);
        field('telefono','Teléfono',$editing['telefono']??'','tel');
        field('correo','Correo electrónico',$editing['correo']??'','email');
        field('direccion','Dirección',$editing['direccion']??'');
        field('fecha_registro','Fecha de registro',$editing['fecha_registro']??date('Y-m-d'),'date',true);
        field('activo','Estado',(string)($editing['activo']??1),'select',true,['1'=>'Activo','0'=>'Inactivo']);
        save_end('clientes',(bool)$editing);echo '</section>';
    }
    $rows=select_all('SELECT id_cliente,nombre,telefono,correo,activo FROM clientes WHERE nombre LIKE ? OR correo LIKE ? OR telefono LIKE ? ORDER BY id_cliente DESC LIMIT 250',[query_search(),query_search(),query_search()]);
    table_block('Listado de clientes',['id_cliente'=>'ID','nombre'=>'Cliente','telefono'=>'Teléfono','correo'=>'Correo','activo'=>'Estado'],$rows,'clientes','id_cliente','Propietarios registrados en el sistema.',$can);
    echo '</div>';
}
function render_mascotas(): void {
    $editing=edit_row('mascotas','id_mascota');$can=allowed(['Administrador','Recepcionista']);
    echo '<div class="record-layout '.(!$can?'wide':'').'">';
    if($can){echo '<section class="panel form-panel"><div class="panel-title"><div><h2>'.($editing?'Editar mascota':'Nueva mascota').'</h2><p>Información del paciente</p></div></div>';
        save_start('mascota_guardar',(int)($editing['id_mascota']??0));
        $currentClient=(int)($editing['id_cliente']??0);
        field('id_cliente','Cliente / propietario',$currentClient,'select',true,choices(list_clients($currentClient),'id_cliente','nombre'));
        field('nombre','Nombre de la mascota',$editing['nombre']??'','text',true);
        field('especie','Especie',$editing['especie']??'','select',true,['Perro'=>'Perro','Gato'=>'Gato','Conejo'=>'Conejo','Ave'=>'Ave','Otro'=>'Otro']);
        field('raza','Raza',$editing['raza']??'');
        field('sexo','Sexo',$editing['sexo']??'','select',true,['Macho'=>'Macho','Hembra'=>'Hembra']);
        field('fecha_nacimiento','Fecha de nacimiento',$editing['fecha_nacimiento']??'','date');
        field('activo','Estado',(string)($editing['activo']??1),'select',true,['1'=>'Activo','0'=>'Inactivo']);
        save_end('mascotas',(bool)$editing);echo '</section>';
    }
    $rows=select_all('SELECT m.id_mascota,m.nombre,m.especie,m.raza,c.nombre AS propietario,m.activo FROM mascotas m JOIN clientes c ON c.id_cliente=m.id_cliente WHERE m.nombre LIKE ? OR c.nombre LIKE ? OR m.especie LIKE ? ORDER BY m.id_mascota DESC LIMIT 250',[query_search(),query_search(),query_search()]);
    table_block('Pacientes registrados',['id_mascota'=>'ID','nombre'=>'Mascota','especie'=>'Especie','raza'=>'Raza','propietario'=>'Propietario','activo'=>'Estado'],$rows,'mascotas','id_mascota','Mascotas asociadas a los clientes.',$can);
    echo '</div>';
}
function render_citas(): void {
    $editing=edit_row('citas','id_cita');
    $currentPet=(int)($editing['id_mascota']??0);
    $currentVet=(int)($editing['id_veterinario']??0);
    echo '<div class="record-layout"><section class="panel form-panel"><div class="panel-title"><div><h2>'.($editing?'Editar cita':'Programar cita').'</h2><p>Agenda de atención veterinaria</p></div></div>';
    save_start('cita_guardar',(int)($editing['id_cita']??0));
    field('id_mascota','Mascota',$currentPet,'select',true,choices(list_pets($currentPet),'id_mascota','etiqueta'));
    field('id_veterinario','Veterinario',$currentVet,'select',true,choices(list_vets($currentVet),'id_usuario','nombre'));
    $fecha=$editing?str_replace(' ','T',substr($editing['fecha_cita'],0,16)):date('Y-m-d\TH:i',strtotime('+1 day'));
    field('fecha_cita','Fecha y hora',$fecha,'datetime-local',true);
    field('motivo','Motivo de consulta',$editing['motivo']??'','text',true);
    field('estado','Estado',$editing['estado']??'Pendiente','select',true,['Pendiente'=>'Pendiente','Confirmada'=>'Confirmada','Atendida'=>'Atendida','Cancelada'=>'Cancelada','No asistió'=>'No asistió']);
    field('observaciones','Observaciones',$editing['observaciones']??'','textarea');
    save_end('citas',(bool)$editing);echo '</section>';
    $rows=select_all('SELECT c.id_cita,DATE_FORMAT(c.fecha_cita,"%Y-%m-%d %H:%i") AS fecha_cita,m.nombre AS mascota,u.nombre AS veterinario,c.motivo,c.estado FROM citas c JOIN mascotas m ON m.id_mascota=c.id_mascota JOIN usuarios u ON u.id_usuario=c.id_veterinario WHERE m.nombre LIKE ? OR c.motivo LIKE ? OR c.estado LIKE ? ORDER BY c.fecha_cita DESC LIMIT 250',[query_search(),query_search(),query_search()]);
    table_block('Agenda de citas',['id_cita'=>'ID','fecha_cita'=>'Fecha','mascota'=>'Mascota','veterinario'=>'Profesional','motivo'=>'Motivo','estado'=>'Estado'],$rows,'citas','id_cita','Eventos de atención de la clínica.');
    echo '</div>';
}
function render_historial(): void {
    $editing=edit_row('historial_clinico','id_historial');$can=allowed(['Administrador','Veterinario']);
    echo '<div class="record-layout '.(!$can?'wide':'').'">';
    if($can){echo '<section class="panel form-panel"><div class="panel-title"><div><h2>'.($editing?'Editar atención':'Registrar atención').'</h2><p>Datos clínicos del paciente</p></div></div>';
        save_start('historia_guardar',(int)($editing['id_historial']??0));
        $currentPet=(int)($editing['id_mascota']??0);
        $currentVet=(int)($editing['id_veterinario']??0);
        $currentAppointment=(int)($editing['id_cita']??0);
        field('id_mascota','Mascota',$currentPet,'select',true,choices(list_pets($currentPet),'id_mascota','etiqueta'));
        $citaRows=select_all(
            'SELECT c.id_cita,CONCAT("#",c.id_cita," · ",m.nombre," · ",DATE_FORMAT(c.fecha_cita,"%d/%m/%Y")) AS etiqueta
             FROM (
                 SELECT id_cita FROM (SELECT id_cita FROM citas ORDER BY id_cita DESC LIMIT 300) AS recientes
                 UNION
                 SELECT id_cita FROM citas WHERE id_cita=?
             ) AS opciones
             JOIN citas c ON c.id_cita=opciones.id_cita
             JOIN mascotas m ON m.id_mascota=c.id_mascota
             ORDER BY c.id_cita DESC',
            [$currentAppointment]
        );
        field('id_cita','Cita relacionada (opcional)',$currentAppointment,'select',false,choices($citaRows,'id_cita','etiqueta'));
        $selectedVet=$editing?$currentVet:(role()==='Veterinario'?actor()['id']:0);
        field('id_veterinario','Veterinario',$selectedVet,'select',true,choices(list_vets($currentVet),'id_usuario','nombre'));
        field('fecha_atencion','Fecha de atención',$editing['fecha_atencion']??date('Y-m-d'),'date',true);
        field('peso_kg','Peso (kg)',$editing['peso_kg']??'','number');
        field('diagnostico','Diagnóstico',$editing['diagnostico']??'','textarea',true);
        field('tratamiento','Tratamiento',$editing['tratamiento']??'','textarea',true);
        field('observaciones','Observaciones',$editing['observaciones']??'','textarea');
        save_end('historial',(bool)$editing);echo '</section>';
    }
    $rows=select_all('SELECT h.id_historial,h.fecha_atencion,m.nombre AS mascota,u.nombre AS veterinario,h.diagnostico,h.tratamiento FROM historial_clinico h JOIN mascotas m ON h.id_mascota=m.id_mascota JOIN usuarios u ON h.id_veterinario=u.id_usuario WHERE m.nombre LIKE ? OR h.diagnostico LIKE ? ORDER BY h.fecha_atencion DESC,h.id_historial DESC LIMIT 250',[query_search(),query_search()]);
    table_block('Atenciones registradas',['id_historial'=>'ID','fecha_atencion'=>'Fecha','mascota'=>'Paciente','veterinario'=>'Profesional','diagnostico'=>'Diagnóstico','tratamiento'=>'Tratamiento'],$rows,'historial','id_historial','Información médica protegida para personal autorizado.',$can);
    if($editing && role()==='Administrador')echo '<div class="danger-zone"><form method="post" onsubmit="return confirm(\'¿Eliminar definitivamente esta atención clínica?\')">'.csrf_field().'<input type="hidden" name="action" value="historia_eliminar"><input type="hidden" name="id" value="'.(int)$editing['id_historial'].'"><button class="btn btn-danger" type="submit">Eliminar este registro clínico</button></form></div>';
    echo '</div>';
}
function render_usuarios(): void {
    require_roles(['Administrador']);$editing=edit_row('usuarios','id_usuario');
    echo '<div class="record-layout"><section class="panel form-panel"><div class="panel-title"><div><h2>'.($editing?'Editar usuario':'Nuevo usuario').'</h2><p>Personal de la clínica</p></div></div>';
    save_start('usuario_guardar',(int)($editing['id_usuario']??0));
    field('nombre','Nombre',$editing['nombre']??'','text',true);
    field('correo','Correo de acceso',$editing['correo']??'','email',true);
    field('id_rol','Rol',$editing['id_rol']??'','select',true,choices(select_all('SELECT id_rol,nombre FROM roles ORDER BY id_rol'),'id_rol','nombre'));
    field('password',$editing?'Nueva contraseña (opcional)':'Contraseña (mínimo 10 caracteres)','','password',!$editing);
    field('activo','Estado',(string)($editing['activo']??1),'select',true,['1'=>'Activo','0'=>'Inactivo']);
    save_end('usuarios',(bool)$editing);echo '</section>';
    $rows=select_all('SELECT u.id_usuario,u.nombre,u.correo,r.nombre AS rol,u.activo FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol WHERE u.nombre LIKE ? OR u.correo LIKE ? ORDER BY u.id_usuario',[query_search(),query_search()]);
    table_block('Equipo de trabajo',['id_usuario'=>'ID','nombre'=>'Nombre','correo'=>'Correo','rol'=>'Rol','activo'=>'Estado'],$rows,'usuarios','id_usuario','Usuarios internos y permisos.');
    echo '</div><section class="panel export-panel"><div><h2>Exportar datos para Power BI</h2><p>Descarga archivos CSV con campos anonimizados. Evita incluir información identificable de propietarios o personal.</p></div><div class="export-links">';
    foreach(['clientes','mascotas','citas','atenciones','usuarios','roles'] as $table)echo '<a href="'.qs('exportar',['tabla'=>$table]).'">↓ '.e($table).'.csv</a>';
    echo '</div></section>';
}
function render_page(string $page): void {
    if($page==='login'){render_login();return;}
    start_layout($page);
    match($page){
        'dashboard'=>render_dashboard(),
        'clientes'=>render_clientes(),
        'mascotas'=>render_mascotas(),
        'citas'=>render_citas(),
        'historial'=>render_historial(),
        'usuarios'=>render_usuarios(),
        default=>render_dashboard(),
    };
    end_layout();
}
