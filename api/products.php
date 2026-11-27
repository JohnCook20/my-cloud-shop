<?php
// Public REST endpoint: GET /api/products.php[?id=1][&q=term]  ->  JSON
define('NO_SESSION', true);
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_out(['error' => 'Method not allowed'], 405);
try {
    if (isset($_GET['id'])) {
        $p = db_one('SELECT id,name,description,price,stock,category,image_url FROM dbo.products WHERE id=? AND is_active=1', [(int)$_GET['id']]);
        $p ? json_out($p) : json_out(['error' => 'Not found'], 404);
    }
    $q = trim($_GET['q'] ?? '');
    json_out(db_all('SELECT id,name,description,price,stock,category,image_url FROM dbo.products WHERE is_active=1 AND (?=\'\' OR name LIKE ?) ORDER BY name', [$q, '%' . $q . '%']));
} catch (RuntimeException $e) { json_out(['error' => 'Server error'], 500); }
