<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('/');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    $u = db_one('SELECT id,name,password,user_role,mfa_enabled,CASE WHEN locked_until > SYSUTCDATETIME() THEN 1 ELSE 0 END AS locked FROM dbo.shopusers WHERE email=?', [$email]);
    $hash = $u ? $u['password'] : password_hash('not-a-real-password', PASSWORD_DEFAULT);   // equalise timing
    $ok = password_verify($pw, $hash) && $u;
    if ($u && $u['locked']) {
        $error = 'Too many failed attempts. Please try again in 15 minutes.';
        audit('login_locked', $email, (int)$u['id']);
    } elseif ($ok) {
        db_exec('UPDATE dbo.shopusers SET failed_logins=0, locked_until=NULL WHERE id=?', [$u['id']]);
        if ($u['mfa_enabled']) {
            session_regenerate_id(true);
            $_SESSION['pending_mfa'] = (int)$u['id'];
            $_SESSION['mfa_tries'] = 0;
            redirect('/mfa.php');
        }
        $next = safe_path($_SESSION['next'] ?? '/');
        unset($_SESSION['next']);
        login_user(['id' => $u['id'], 'name' => $u['name'], 'role' => $u['user_role']]);
        redirect($next);
    } else {
        $error = 'Invalid email or password.';
        if ($u) {
            db_exec('UPDATE dbo.shopusers SET
                locked_until = CASE WHEN failed_logins+1 >= 5 THEN DATEADD(minute,15,SYSUTCDATETIME()) ELSE locked_until END,
                failed_logins = CASE WHEN failed_logins+1 >= 5 THEN 0 ELSE failed_logins+1 END WHERE id=?', [$u['id']]);
            audit('login_failed', $email, (int)$u['id']);
        }
    }
}
page_header('Log in');
?>
<div class="panel narrow"><h1>Log in</h1>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<label>Email</label><input type="email" name="email" required>
<label>Password</label><input type="password" name="password" required autocomplete="current-password">
<p><button class="btn">Log in</button></p></form>
<?php if (getenv('OAUTH_CLIENT_ID')): ?><p><a class="btn secondary" href="/oauth_login.php">Sign in with Microsoft</a></p><?php endif; ?>
<p>No account? <a href="/register.php">Register</a></p></div>
<?php page_footer();
