<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/bootstrap.php';

$lockName = null;
try {
    $database = (string) db()->query('SELECT DATABASE()')->fetchColumn();
    $lockName = 'garras-install-' . substr(hash('sha256', $database), 0, 40);
    $lock = select_one('SELECT GET_LOCK(?,10) AS obtenido', [$lockName]);
    if ((int) ($lock['obtenido'] ?? 0) !== 1) {
        throw new RuntimeException('Otra instalación está en curso. Vuelve a intentarlo.');
    }

    $clinicalTables = ['roles', 'usuarios', 'clientes', 'mascotas', 'citas', 'historial_clinico'];
    $placeholders = implode(',', array_fill(0, count($clinicalTables), '?'));
    $existing = select_all(
        'SELECT TABLE_NAME AS nombre FROM information_schema.tables
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . $placeholders . ')',
        $clinicalTables
    );
    if (count($existing) > 0 && count($existing) < count($clinicalTables)) {
        throw new RuntimeException(
            'La instalación clínica está incompleta. Se encontraron ' . count($existing)
            . ' de las 6 tablas. Revisa la base de datos antes de continuar.'
        );
    }
    if (!$existing) {
        $source = file_get_contents(__DIR__ . '/../sql/garras_huellas.sql');
        if ($source === false || !preg_match('/^CREATE TABLE\s+`?roles`?\s*\(/mi', $source, $matches, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException('No se encontró el esquema clínico inicial.');
        }
        // La cabecera original contiene instrucciones para una reinstalación manual.
        $schema = substr($source, $matches[0][1]);
        if (preg_match('/^\s*(?:DROP\b|USE\b|CREATE\s+DATABASE\b)/mi', $schema)) {
            throw new RuntimeException('El esquema clínico contiene una instrucción de reinstalación no permitida.');
        }
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $schema) as $statement) {
            if (trim($statement) !== '') db()->exec($statement);
        }
    }
    require __DIR__ . '/instalar_comercio.php';
} catch (Throwable $exception) {
    fwrite(STDERR, 'No se pudo inicializar el sistema. ' . $exception->getMessage() . PHP_EOL);
    exit(1);
} finally {
    if ($lockName !== null) {
        try {
            run_sql('SELECT RELEASE_LOCK(?)', [$lockName]);
        } catch (PDOException $exception) {
            // El cierre de la conexión también libera el bloqueo de instalación.
        }
    }
}
