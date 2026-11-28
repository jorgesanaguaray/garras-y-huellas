<?php
/** Exportación autorizada y anonimizada para la tarea de Power BI. */
$allowed = [
  'roles' => 'SELECT id_rol,nombre FROM roles',
  'usuarios' => 'SELECT id_usuario,id_rol,CONCAT("PERSONAL-", LPAD(id_usuario,3,"0")) AS codigo_profesional,activo FROM usuarios',
  'clientes' => 'SELECT id_cliente,CONCAT("CLI-", LPAD(id_cliente,4,"0")) AS codigo_cliente,fecha_registro,activo FROM clientes',
  'mascotas' => 'SELECT id_mascota,id_cliente,CONCAT("M-",LPAD(id_mascota,4,"0")) AS codigo_mascota,especie,raza,sexo,fecha_nacimiento,activo FROM mascotas',
  'citas' => 'SELECT id_cita,id_mascota,id_veterinario,fecha_cita,motivo,estado,creado_en FROM citas',
  'atenciones' => 'SELECT id_historial AS id_atencion,id_mascota,id_cita,id_veterinario,fecha_atencion FROM historial_clinico',
];
$tabla=(string)($_GET['tabla']??'citas');
if(!array_key_exists($tabla,$allowed)){http_response_code(400);exit('Tabla no válida');}
$rows=select_all($allowed[$tabla]);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$tabla.'_anonimizado.csv"');
header('Cache-Control: no-store');
$out=fopen('php://output','wb');
fwrite($out,"\xEF\xBB\xBF");
// Encabezado incluso en una tabla vacía.
$columns = [
 'roles'=>['id_rol','nombre'],
 'usuarios'=>['id_usuario','id_rol','codigo_profesional','activo'],
 'clientes'=>['id_cliente','codigo_cliente','fecha_registro','activo'],
 'mascotas'=>['id_mascota','id_cliente','codigo_mascota','especie','raza','sexo','fecha_nacimiento','activo'],
 'citas'=>['id_cita','id_mascota','id_veterinario','fecha_cita','motivo','estado','creado_en'],
 'atenciones'=>['id_atencion','id_mascota','id_cita','id_veterinario','fecha_atencion'],
];
fputcsv($out,$columns[$tabla]);
foreach($rows as $row)fputcsv($out,$row);
fclose($out);
