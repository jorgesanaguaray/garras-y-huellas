<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/bootstrap.php';

try {
    $sql = file_get_contents(__DIR__ . '/../sql/comercio.sql');
    if ($sql === false) throw new RuntimeException('No se pudo leer sql/comercio.sql.');
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);
    foreach ($statements as $statement) {
        if (trim($statement) !== '') db()->exec($statement);
    }
    fwrite(STDOUT, "Tienda instalada. Las existencias y los pedidos anteriores se conservaron.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'No se pudo instalar la tienda. ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
