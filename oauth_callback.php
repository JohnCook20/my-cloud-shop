<?php
require __DIR__ . '/includes/bootstrap.php';
$cid = getenv('OAUTH_CLIENT_ID');
$secret = getenv('OAUTH_CLIENT_SECRET');
$redirectUri = getenv('OAUTH_REDIRECT_URI');
$tenant = getenv('OAUTH_TENANT') ?: 'common';

function oauth_fail(): void { flash('Microsoft sign-in failed.', 'error'); redirect('/login.php'); }
function http_json(string $url, array $opts): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, $opts + [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $body = curl_exec($ch);
    curl_close($ch);
    return $body ? json_decode($body, true) : null;
}

if (!$cid || !$secret || !$redirectUri) oauth_fail();
if (!hash_equals((string)($_SESSION['oauth_state'] ?? ''), (string)($_GET['state'] ?? '')) || empty($_GET['code'])) oauth_fail();
unset($_SESSION['oauth_state']);

$tok = http_json("https://login.microsoftonline.com/$tenant/oauth2/v2.0/token", [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'client_id' => $cid, 'client_secret' => $secret, 'code' => $_GET['code'],
        'redirect_uri' => $redirectUri, 'grant_type' => 'authorization_code', 'scope' => 'openid profile email',
    ]),
]);
if (empty($tok['access_token'])) oauth_fail();
$info = http_json('https://graph.microsoft.com/oidc/userinfo', [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok['access_token']]]);
$email = strtolower((string)($info['email'] ?? $info['preferred_username'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) oauth_fail();
$name = mb_substr((string)($info['name'] ?? $email), 0, 100);

$u = db_one('SELECT id,name,user_role FROM dbo.shopusers WHERE email=?', [$email]);
if (!$u) {
    $u = db_one("INSERT INTO dbo.shopusers (name,email,password,oauth_provider) OUTPUT INSERTED.id AS id, INSERTED.name AS name, INSERTED.user_role AS user_role VALUES (?,?,?,'microsoft')",
        [$name, $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)]);
    audit('register_oauth', $email, (int)$u['id']);
}
$next = safe_path($_SESSION['next'] ?? '/');
unset($_SESSION['next']);
login_user(['id' => $u['id'], 'name' => $u['name'], 'role' => $u['user_role']]);
redirect($next);
