<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/actions.php';
require __DIR__.'/app/views.php';
require __DIR__.'/app/commerce.php';
require __DIR__.'/app/commerce_views.php';
require __DIR__.'/app/about_views.php';

try {
    if ($_SERVER['REQUEST_METHOD']==='POST') handle_post();
    $page=trim((string)($_GET['page']??'catalogo'));
    $publicPages=['catalogo','carrito','confirmar','pedido','nosotros'];
    if(in_array($page,$publicPages,true)) {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        render_commerce_page($page);
        exit;
    }
    $pages=['login','dashboard','clientes','mascotas','citas','historial','usuarios','exportar'];
    if(!in_array($page,$pages,true))$page='dashboard';
    $authenticated=logged();
    if(!$authenticated && $page!=='login')go('login');
    if($authenticated && $page==='login')go('dashboard');
    if($page==='usuarios' && !allowed(['Administrador']))forbid();
    if($page==='exportar') {
        require_roles(['Administrador']);
        require __DIR__.'/app/exportar.php';
        exit;
    }
    render_page($page);
}
catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(503);
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Base de datos no disponible</title><style>body{font-family:system-ui;background:#f5f8fc;color:#18324b;padding:60px;max-width:720px;margin:auto}article{background:white;border-radius:20px;padding:35px;box-shadow:0 12px 30px #00234413}</style><article><h1>La base de datos no está disponible</h1><p>Comprueba que MySQL esté iniciado en XAMPP y revisa <code>config.php</code>. Para completar la instalación de la tienda, sigue los pasos de <code>README.md</code> y ejecuta <code>php tools/instalar_comercio.php</code>.</p><a href="index.php?page=login">Acceso del personal</a></article></html>';
}
