<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // toggles an item on/off the wishlist
    csrf_check();
    $pid = (int)($_POST['product_id'] ?? 0);
    if (db_one('SELECT id FROM dbo.products WHERE id=? AND is_active=1', [$pid])) {
        if (db_exec('DELETE FROM dbo.wishlist WHERE user_id=? AND product_id=?', [$uid, $pid]) === 0) {
            db_exec('INSERT INTO dbo.wishlist (user_id,product_id) VALUES (?,?)', [$uid, $pid]);
            flash('Saved to your wishlist.', 'ok');
        } else flash('Removed from your wishlist.');
    }
    redirect(safe_path($_POST['back'] ?? '/wishlist.php', '/wishlist.php'));
}

$items = db_all('SELECT p.id,p.name,p.price,p.stock FROM dbo.wishlist w JOIN dbo.products p ON p.id=w.product_id WHERE w.user_id=? AND p.is_active=1 ORDER BY w.added_at DESC', [$uid]);
page_header('Wishlist');
?>
<h1>Your wishlist</h1>
<?php if (!$items): ?><p>Nothing saved yet. <a href="/">Browse products</a></p><?php else: ?>
<table><tr><th>Product</th><th>Price</th><th>Stock</th><th></th></tr>
<?php foreach ($items as $i): ?>
<tr><td><?= e($i['name']) ?></td><td><?= money($i['price']) ?></td><td><?= $i['stock'] > 0 ? (int)$i['stock'] : 'Out of stock' ?></td><td class="actions">
<form method="post" action="/cart.php"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$i['id'] ?>"><input type="hidden" name="qty" value="1"><input type="hidden" name="back" value="/wishlist.php"><button class="btn" <?= $i['stock'] < 1 ? 'disabled' : '' ?>>Add to cart</button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$i['id'] ?>"><button class="btn danger">Remove</button></form></td></tr>
<?php endforeach; ?></table>
<?php endif; page_footer();
