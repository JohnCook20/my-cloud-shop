<?php
require __DIR__ . '/includes/bootstrap.php';
$error = '';
$name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $error = 'Please enter your full name (2-100 characters).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) $error = 'Please enter a valid email address.';
    elseif (strlen($pw) < 10 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $error = 'Password must be at least 10 characters and include a letter and a number.';
    elseif (db_one('SELECT id FROM dbo.shopusers WHERE email=?', [$email])) $error = 'An account with that email already exists.';
    else {
        try {
            db_exec('INSERT INTO dbo.shopusers (name,email,password) VALUES (?,?,?)', [$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            audit('register', $email);
            flash('Account created. Please log in.', 'ok');
            redirect('/login.php');
        } catch (RuntimeException $ex) { $error = 'Could not create your account. Please try again.'; }
    }
}
page_header('Register');
?>
<div class="panel narrow"><h1>Create account</h1>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<label>Full name</label><input type="text" name="name" value="<?= e($name) ?>" required>
<label>Email</label><input type="email" name="email" value="<?= e($email) ?>" required>
<label>Password (10+ characters, letter and number)</label><input type="password" name="password" required autocomplete="new-password">
<p><button class="btn">Register</button></p></form>
<p>Already registered? <a href="/login.php">Log in</a></p></div>
<?php page_footer();
