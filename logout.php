<?php
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    audit('logout');
    $_SESSION = [];
    session_destroy();
}
redirect('/');
