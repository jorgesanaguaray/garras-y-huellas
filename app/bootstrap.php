<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('America/Guayaquil');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => getenv('VET_SECURE_COOKIES') === '1'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(): PDO {
    static $connection;
    if ($connection instanceof PDO) return $connection;
    $config = require __DIR__ . '/../config.php';
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'], $config['port'], $config['database']);
    $connection = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $connection;
}

function e(mixed $input): string { return htmlspecialchars((string)($input ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function h(mixed $input): string { return e($input); }
function qs(string $page, array $params = []): string { return 'index.php?' . http_build_query(array_merge(['page' => $page], $params)); }
function go(string $page, array $params = []): never { header('Location: ' . qs($page, $params), true, 303); exit; }
function actor(): ?array {
    static $current;
    $id = (int) ($_SESSION['usuario']['id'] ?? 0);
    if ($id < 1) return null;
    if ($current !== null) return $current;

    $current = select_one(
        'SELECT u.id_usuario AS id, u.nombre, u.correo, r.nombre AS rol
         FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol
         WHERE u.id_usuario=? AND u.activo=1',
        [$id]
    );
    if ($current === null) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    return $current;
}
function logged(): bool { return actor() !== null; }
function role(): string { return (string) (actor()['rol'] ?? ''); }
function allowed(array $roles): bool { return in_array(role(), $roles, true); }
function forbid(): never { http_response_code(403); exit('Acceso denegado.'); }
function require_roles(array $roles): void { if (!allowed($roles)) forbid(); }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = ['message' => $message, 'type' => $type]; }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function check_csrf(): void {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals(csrf(), $token)) {
        http_response_code(403);
        exit('Token CSRF inválido. Recarga la página.');
    }
}
function cut(string $text, int $length): string { return function_exists('mb_substr') ? mb_substr($text, 0, $length, 'UTF-8') : substr($text, 0, $length); }
function request(string $key, int $max = 255): string { return cut(trim((string)($_POST[$key] ?? '')), $max); }
function positive(string $key): int { return max(0, (int) ($_POST[$key] ?? 0)); }
function must(string $value, string $field): void { if ($value === '') throw new DomainException('El campo «' . $field . '» es obligatorio.'); }
function valid_date(string $value, string $field, bool $withTime=false): void {
    $format = $withTime ? '!Y-m-d\TH:i' : '!Y-m-d';
    $date = DateTimeImmutable::createFromFormat($format, $value);
    $errors = DateTimeImmutable::getLastErrors();
    if ($value === '' || $date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        throw new DomainException('La fecha «' . $field . '» es inválida.');
    }
}
function select_all(string $sql, array $params=[]): array { $p=db()->prepare($sql); $p->execute($params); return $p->fetchAll(); }
function select_one(string $sql, array $params=[]): ?array { $p=db()->prepare($sql); $p->execute($params); $row=$p->fetch(); return $row === false ? null : $row; }
function run_sql(string $sql, array $params=[]): void { $p=db()->prepare($sql); $p->execute($params); }
function total(string $table): int {
    $allowed=['clientes','mascotas','citas','historial_clinico','usuarios'];
    if (!in_array($table, $allowed, true)) throw new LogicException('Tabla no permitida');
    return (int)db()->query("SELECT COUNT(*) FROM $table")->fetchColumn();
}
function status_text(string $s): string { return match($s) { 'Pendiente'=>'Pendiente','Confirmada'=>'Confirmada','Atendida'=>'Atendida','Cancelada'=>'Cancelada','No asistió'=>'No asistió',default=>$s}; }
function status_class(string $s): string { return match($s) { 'Atendida','Confirmada'=>'good','Pendiente'=>'wait','Cancelada','No asistió'=>'bad',default=>'neutral'}; }
