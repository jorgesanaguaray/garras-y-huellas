<?php
/** Configuración local. Para XAMPP normalmente root y contraseña vacía. */
return [
    'host' => getenv('VET_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('VET_DB_PORT') ?: '3306',
    'database' => getenv('VET_DB_NAME') ?: 'garras_huellas',
    'username' => getenv('VET_DB_USER') ?: 'root',
    'password' => getenv('VET_DB_PASS') ?: '',
];
