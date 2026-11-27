<?php
function page_header(string $title): void {
    $u = current_user();
    $cart = 0;
    if ($u) {
        $r = db_one('SELECT ISNULL(SUM(quantity),0) AS c FROM dbo.cart_items WHERE user_id=?', [$u['id']]);
        $cart = (int)($r['c'] ?? 0);
    }
    ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - CloudCart</title>
<link rel="stylesheet" href="/assets/style.css">
</head><body>
<header class="top"><div class="wrap bar">
  <a class="brand" href="/">CloudCart</a>
  <nav>
    <a href="/">Shop</a>
    <?php if ($u): ?>
      <a href="/wishlist.php">Wishlist</a>
      <a href="/cart.php">Cart (<?= $cart ?>)</a>
      <a href="/orders.php">Orders</a>
      <a href="/mfa_setup.php">Security</a>
      <?php if ($u['role'] === 'admin'): ?>
        <a href="/admin/products.php">Manage products</a>
        <a href="/admin/orders.php">All orders</a>
      <?php endif; ?>
      <form class="inline" method="post" action="/logout.php"><?= csrf_field() ?><button class="linkbtn">Log out (<?= e($u['name']) ?>)</button></form>
    <?php else: ?>
      <a href="/login.php">Log in</a>
      <a href="/register.php">Register</a>
    <?php endif; ?>
  </nav>
</div></header>
<main class="wrap">
<?php foreach ((array)flash() as [$type, $msg]): ?>
  <div class="flash <?= e($type) ?>"><?= e($msg) ?></div>
<?php endforeach;
}
function page_footer(): void {
    $inst = substr((string)(getenv('WEBSITE_INSTANCE_ID') ?: gethostname()), 0, 8);
    ?></main>
<footer class="wrap muted small">CloudCart demo &middot; served by instance <?= e($inst) ?></footer>
<script src="/assets/app.js" defer></script>
</body></html>
<?php
}
