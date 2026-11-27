<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/totp.php';
$uid = $_SESSION['pending_mfa'] ?? null;
if (!$uid) redirect('/login.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['mfa_tries'] = ($_SESSION['mfa_tries'] ?? 0) + 1;
    if ($_SESSION['mfa_tries'] > 5) {
        unset($_SESSION['pending_mfa']);
        flash('Too many incorrect codes. Please log in again.', 'error');
        redirect('/login.php');
    }
    $u = db_one('SELECT id,name,user_role,mfa_secret FROM dbo.shopusers WHERE id=?', [$uid]);
    if ($u && totp_verify((string)$u['mfa_secret'], (string)($_POST['code'] ?? ''))) {
        $next = safe_path($_SESSION['next'] ?? '/');
        unset($_SESSION['next']);
        login_user(['id' => $u['id'], 'name' => $u['name'], 'role' => $u['user_role']]);
        redirect($next);
    }
    $error = 'Incorrect code.';
    audit('mfa_failed', '', (int)$uid);
}
page_header('Two-factor code');
?>
<div class="panel narrow"><h1>Two-factor authentication</h1>
<p>Enter the 6-digit code from your authenticator app.</p>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><label>Code</label>
<input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required>
<p><button class="btn">Verify</button></p></form></div>
<?php page_footer();
