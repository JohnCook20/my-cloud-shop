<?php
// Core bootstrap: security headers, database, DB-backed sessions, helpers, auth. Requires PHP 8.1+.

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'");
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

$https = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

class UserError extends RuntimeException {}

// ---------- Database (credentials come from App Service environment variables) ----------
function db() {
    static $conn = null;
    if ($conn) return $conn;
    $conn = sqlsrv_connect(getenv('DB_SERVER'), [
        'Database' => getenv('DB_NAME'), 'Uid' => getenv('DB_USER'), 'PWD' => getenv('DB_PASS'),
        'Encrypt' => 1, 'TrustServerCertificate' => 0, 'LoginTimeout' => 30,
        'CharacterSet' => 'UTF-8', 'ReturnDatesAsStrings' => true,
    ]);
    if (!$conn) {
        error_log('DB connect failed: ' . json_encode(sqlsrv_errors()));
        http_response_code(503);
        exit('Service temporarily unavailable. Please try again.');
    }
    return $conn;
}
function db_query(string $sql, array $params = []) {
    $stmt = sqlsrv_query(db(), $sql, $params);
    if ($stmt === false) {
        error_log('SQL error: ' . json_encode(sqlsrv_errors()));
        throw new RuntimeException('Database error');
    }
    return $stmt;
}
function db_all(string $sql, array $params = []): array {
    $stmt = db_query($sql, $params);
    $rows = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) $rows[] = $r;
    return $rows;
}
function db_one(string $sql, array $params = []) {
    $stmt = db_query($sql, $params);
    $r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    return $r ?: null;
}
function db_exec(string $sql, array $params = []): int {
    $stmt = db_query($sql, $params);
    $n = sqlsrv_rows_affected($stmt);
    return $n === false ? 0 : (int)$n;
}

// ---------- Sessions stored in Azure SQL so any scaled-out instance can serve any user ----------
class DbSessionHandler implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false {
        $r = db_one('SELECT data FROM dbo.sessions WHERE id=? AND expires > SYSUTCDATETIME()', [$id]);
        return $r ? (string)$r['data'] : '';
    }
    public function write(string $id, string $data): bool {
        try {
            $n = db_exec('UPDATE dbo.sessions SET data=?, expires=DATEADD(minute,60,SYSUTCDATETIME()) WHERE id=?', [$data, $id]);
            if ($n === 0) db_exec('INSERT INTO dbo.sessions (id,data,expires) VALUES (?,?,DATEADD(minute,60,SYSUTCDATETIME()))', [$id, $data]);
            return true;
        } catch (Throwable $t) { error_log($t->getMessage()); return false; }
    }
    public function destroy(string $id): bool { db_exec('DELETE FROM dbo.sessions WHERE id=?', [$id]); return true; }
    public function gc(int $max_lifetime): int|false { return db_exec('DELETE FROM dbo.sessions WHERE expires < SYSUTCDATETIME()'); }
}
if (!defined('NO_SESSION') && PHP_SAPI !== 'cli') {
    session_set_save_handler(new DbSessionHandler(), true);
    session_name('cloudcart');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// ---------- Helpers ----------
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to) { header('Location: ' . $to); exit; }
function money($n): string { return '£' . number_format((float)$n, 2); }
function fmt_dt($s): string { return $s ? substr((string)$s, 0, 16) . ' UTC' : ''; }
function img_src(?string $p): string {
    if (!$p) return '';
    if (preg_match('#^https?://#', $p)) return $p;
    return rtrim((string)getenv('CDN_BASE_URL'), '/') . $p;   // set CDN_BASE_URL to your Front Door / CDN host
}
function safe_path($p, string $default = '/'): string {
    if (is_string($p) && $p !== '' && $p[0] === '/' && !in_array($p[1] ?? '', ['/', '\\'], true)) return $p;
    return $default;
}
function flash(?string $msg = null, string $type = 'info') {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
function json_out($data, int $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Invalid request token.'); }
}

// ---------- Auth ----------
function current_user() {
    return isset($_SESSION['uid']) ? ['id' => (int)$_SESSION['uid'], 'name' => $_SESSION['name'], 'role' => $_SESSION['role']] : null;
}
function login_user(array $u): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['name'] = $u['name'];
    $_SESSION['role'] = $u['role'];
    unset($_SESSION['pending_mfa'], $_SESSION['mfa_tries']);
    audit('login', '', (int)$u['id']);
}
function require_login(): void {
    if (!current_user()) { $_SESSION['next'] = $_SERVER['REQUEST_URI']; redirect('/login.php'); }
}
function require_admin(): void {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); exit('Forbidden'); }
}
function audit(string $action, string $detail = '', ?int $uid = null): void {
    try {
        db_exec('INSERT INTO dbo.audit_log (user_id, action, detail, ip) VALUES (?,?,?,?)',
            [$uid ?? ($_SESSION['uid'] ?? null), $action, mb_substr($detail, 0, 400), $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $t) { /* never block the request on logging */ }
}

require_once __DIR__ . '/layout.php';
