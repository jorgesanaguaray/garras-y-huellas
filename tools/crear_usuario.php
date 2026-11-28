<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

try {
    $email = trim((string) getenv('VET_SETUP_EMAIL'));
    $name = trim((string) getenv('VET_SETUP_NAME'));
    $password = (string) getenv('VET_SETUP_PASSWORD');
    $role = trim((string) getenv('VET_SETUP_ROLE'));
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Configura VET_SETUP_EMAIL con un correo válido.');
    }
    if ($name === '' || cut($name, 100) !== $name) {
        throw new DomainException('Configura VET_SETUP_NAME con un nombre de hasta 100 caracteres.');
    }
    if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('VET_SETUP_PASSWORD debe contener entre 10 y 72 bytes y ningún byte nulo.');
    }
    if ($role === '' || cut($role, 50) !== $role) {
        throw new DomainException('Configura VET_SETUP_ROLE con el nombre de un rol existente.');
    }
    $selectedRole = select_one('SELECT id_rol FROM roles WHERE nombre=?', [$role]);
    if (!$selectedRole) throw new DomainException('VET_SETUP_ROLE no corresponde a un rol existente.');
    $hash = password_hash($password, PASSWORD_DEFAULT);
    run_sql(
        'INSERT INTO usuarios (id_rol,nombre,correo,password_hash,activo) VALUES (?,?,?,?,1)
         ON DUPLICATE KEY UPDATE id_rol=VALUES(id_rol),nombre=VALUES(nombre),
             password_hash=VALUES(password_hash),activo=1',
        [$selectedRole['id_rol'], $name, $email, $hash]
    );
    fwrite(STDOUT, "Usuario creado o actualizado y activado correctamente.\n");
} catch (DomainException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
} catch (PDOException $exception) {
    fwrite(STDERR, "No se pudo guardar el usuario. Revisa la conexión y la instalación de las tablas.\n");
    exit(1);
}
