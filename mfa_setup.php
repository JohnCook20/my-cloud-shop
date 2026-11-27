<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/totp.php';
require_login();
$uid = (int)$_SESSION['uid'];
$u = db_one('SELECT email,mfa_enabled,mfa_secret FROM dbo.shopusers WHERE id=?', [$uid]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $code = (string)($_POST['code'] ?? '');
    if (($_POST['action'] ?? '') === 'enable' && !$u['mfa_enabled']) {
        $secret = $_SESSION['mfa_setup'] ?? '';
        if ($secret && totp_verify($secret, $code)) {
            db_exec('UPDATE dbo.shopusers SET mfa_secret=?, mfa_enabled=1 WHERE id=?', [$secret, $uid]);
            unset($_SESSION['mfa_setup']);
            audit('mfa_enabled');
            flash('Two-factor authentication is now enabled.', 'ok');
        } else flash('That code was not correct. Try again.', 'error');
    } elseif (($_POST['action'] ?? '') === 'disable' && $u['mfa_enabled']) {
        if (totp_verify((string)$u['mfa_secret'], $code)) {
            db_exec('UPDATE dbo.shopusers SET mfa_secret=NULL, mfa_enabled=0 WHERE id=?', [$uid]);
            audit('mfa_disabled');
            flash('Two-factor authentication disabled.');
        } else flash('That code was not correct.', 'error');
    }
    redirect('/mfa_setup.php');
}
if (!$u['mfa_enabled'] && empty($_SESSION['mfa_setup'])) $_SESSION['mfa_setup'] = totp_new_secret();
page_header('Security');
?>
<div class="panel narrow"><h1>Two-factor authentication</h1>
<?php if ($u['mfa_enabled']): ?>
  <p>Status: <strong>enabled</strong>. Enter a current code to turn it off.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="disable">
  <label>Code</label><input type="text" name="code" inputmode="numeric" maxlength="7" required><p><button class="btn danger">Disable</button></p></form>
<?php else: ?>
  <p>In your authenticator app (Microsoft or Google Authenticator) choose <em>Enter a setup key</em> and add:</p>
  <p>Account: <code><?= e($u['email']) ?></code><br>Key: <code><?= e($_SESSION['mfa_setup']) ?></code><br>Type: time-based</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="enable">
  <label>Enter the 6-digit code to confirm</label><input type="text" name="code" inputmode="numeric" maxlength="7" required><p><button class="btn">Enable</button></p></form>
<?php endif; ?></div>
<?php page_footer();
