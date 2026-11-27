<?php
require __DIR__ . '/includes/bootstrap.php';
$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['category'] ?? '');
$like = '%' . $q . '%';
$products = db_all(
    "SELECT id,name,description,price,stock,category,image_url FROM dbo.products
     WHERE is_active=1 AND (?='' OR name LIKE ? OR description LIKE ?) AND (?='' OR category=?) ORDER BY name",
    [$q, $like, $like, $cat, $cat]);
$cats = db_all("SELECT DISTINCT category FROM dbo.products WHERE is_active=1 AND category IS NOT NULL ORDER BY category");
$u = current_user();
$wished = [];
if ($u) foreach (db_all('SELECT product_id FROM dbo.wishlist WHERE user_id=?', [$u['id']]) as $w) $wished[$w['product_id']] = true;
page_header('Shop');
?>
<h1>Products</h1>
<form class="row" method="get" action="/">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search products">
  <select name="category"><option value="">All categories</option>
    <?php foreach ($cats as $c): ?><option <?= $c['category'] === $cat ? 'selected' : '' ?>><?= e($c['category']) ?></option><?php endforeach; ?>
  </select>
  <button class="btn">Search</button>
</form>
<?php if (!$products): ?><p>No products found.</p><?php endif; ?>
<div class="grid">
<?php foreach ($products as $p): ?>
  <article class="card">
    <div class="thumb"><?php if ($p['image_url']): ?><img src="<?= e(img_src($p['image_url'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php else: ?><span><?= e(mb_substr($p['name'], 0, 1)) ?></span><?php endif; ?></div>
    <h3><?= e($p['name']) ?></h3>
    <p class="muted"><?= e($p['category']) ?> &middot; <?= e($p['description']) ?></p>
    <p class="price"><?= money($p['price']) ?> <span class="muted small stock" data-id="<?= (int)$p['id'] ?>"><?= $p['stock'] > 0 ? (int)$p['stock'] . ' in stock' : 'Out of stock' ?></span></p>
    <div class="actions">
      <?php if ($u): ?>
        <form method="post" action="/cart.php"><?= csrf_field() ?>
          <input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <input type="hidden" name="qty" value="1"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
          <button class="btn" <?= $p['stock'] < 1 ? 'disabled' : '' ?>>Add to cart</button></form>
        <form method="post" action="/wishlist.php"><?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
          <button class="btn secondary"><?= isset($wished[$p['id']]) ? '♥ Saved' : '♡ Wishlist' ?></button></form>
      <?php else: ?><a class="btn" href="/login.php">Log in to buy</a><?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php page_footer();
