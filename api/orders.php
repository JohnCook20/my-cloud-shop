<?php
// REST endpoint (login required): GET /api/orders.php -> the signed-in user's orders as JSON
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['error' => 'Method not allowed'], 405);
if (!current_user()) json_out(['error' => 'Authentication required'], 401);
try {
    json_out(db_all('SELECT id,status,total,created_at,updated_at FROM dbo.orders WHERE user_id=? ORDER BY id DESC', [$_SESSION['uid']]));
} catch (RuntimeException $e) { json_out(['error' => 'Server error'], 500); }
