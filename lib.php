<?php
declare(strict_types=1);

function app_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $path = __DIR__ . '/config.php';
    if (!is_file($path)) {
        http_response_code(503);
        exit('DEVIL is not installed yet. Open /install.php.');
    }
    $cfg = require $path;
    return $cfg;
}
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = app_config()['db'];
    $dsn = 'mysql:host='.$c['host'].';dbname='.$c['name'].';charset='.($c['charset'] ?? 'utf8mb4');
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
function start_app_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $cfg = is_file(__DIR__.'/config.php') ? (require __DIR__.'/config.php') : [];
    session_name($cfg['session_name'] ?? 'DEVILSESSID');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function json_out(array $data, int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function require_csrf(): void {
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$token || !hash_equals($_SESSION['csrf'] ?? '', (string)$token)) json_out(['error'=>'Security token expired. Refresh the page.'], 419);
}
function require_user(): int {
    if (empty($_SESSION['user_key_id'])) json_out(['error'=>'Please unlock with your access key.'], 401);
    return (int)$_SESSION['user_key_id'];
}
function require_admin(): int {
    if (empty($_SESSION['admin_id'])) json_out(['error'=>'Administrator login required.'], 401);
    return (int)$_SESSION['admin_id'];
}
function storage_dir(): string {
    $p = app_config()['storage_path'];
    if (!is_dir($p) && !mkdir($p, 0700, true) && !is_dir($p)) throw new RuntimeException('Private storage directory cannot be created.');
    return rtrim($p, DIRECTORY_SEPARATOR);
}
function clean_expired_files(): int {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $q = $pdo->query("SELECT id, stored_name FROM files WHERE expires_at <= NOW() AND active_downloads = 0");
        $rows = $q->fetchAll();
        $del = $pdo->prepare("DELETE FROM files WHERE id = ?");
        foreach ($rows as $r) {
            $path = storage_dir().'/'.$r['stored_name'];
            if (is_file($path)) @unlink($path);
            $del->execute([$r['id']]);
        }
        $pdo->commit();
        return count($rows);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
function log_event(?int $keyId, ?int $fileId, string $event, string $detail=''): void {
    $q=db()->prepare("INSERT INTO transfer_logs (access_key_id,file_id,event,detail,ip_address,created_at) VALUES (?,?,?,?,?,NOW())");
    $q->execute([$keyId,$fileId,$event,substr($detail,0,250),substr($_SERVER['REMOTE_ADDR'] ?? '',0,45)]);
}
