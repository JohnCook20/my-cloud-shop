<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, min(10, (int)($_POST['qty'] ?? 1)));
    $p = db_one('SELECT id,stock FROM dbo.products WHERE id=? AND is_active=1', [$pid]);
    $cur = db_one('SELECT quantity FROM dbo.cart_items WHERE user_id=? AND product_id=?', [$uid, $pid]);
    $back = '/cart.php';
    if ($action === 'remove') {
        db_exec('DELETE FROM dbo.cart_items WHERE user_id=? AND product_id=?', [$uid, $pid]);
    } elseif (!$p) {
        flash('Product not found.', 'error');
    } elseif ((int)$p['stock'] < 1) {
        flash('Sorry, that item is out of stock.', 'error');
        $back = safe_path($_POST['back'] ?? '/');
    } elseif ($action === 'add' || $action === 'update') {
        $new = $action === 'add' ? ($cur ? (int)$cur['quantity'] : 0) + $qty : $qty;
        $new = min($new, (int)$p['stock'], 10);
        if ($cur) db_exec('UPDATE dbo.cart_items SET quantity=? WHERE user_id=? AND product_id=?', [$new, $uid, $pid]);
        else db_exec('INSERT INTO dbo.cart_items (user_id,product_id,quantity) VALUES (?,?,?)', [$uid, $pid, $new]);
        if ($action === 'add') { flash('Added to cart.', 'ok'); $back = safe_path($_POST['back'] ?? '/'); }
    }
    redirect($back);
}

$items = db_all('SELECT c.product_id,c.quantity,p.name,p.price,p.stock FROM dbo.cart_items c JOIN dbo.products p ON p.id=c.product_id WHERE c.user_id=? AND p.is_active=1 ORDER BY p.name', [$uid]);
$total = 0;
page_header('Cart');
?>
<h1>Your cart</h1>
<?php if (!$items): ?><p>Your cart is empty. <a href="/">Browse products</a></p><?php else: ?>
<table><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
<?php foreach ($items as $i): $sub = $i['price'] * $i['quantity']; $total += $sub; ?>
<tr><td><?= e($i['name']) ?></td><td><?= money($i['price']) ?></td>
<td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?= (int)$i['product_id'] ?>">
<input class="qty" type="number" name="qty" min="1" max="10" value="<?= (int)$i['quantity'] ?>"> <button class="btn secondary">Update</button></form></td>
<td><?= money($sub) ?></td>
<td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$i['product_id'] ?>"><button class="btn danger">Remove</button></form></td></tr>
<?php endforeach; ?>
<tr><th colspan="3">Total</th><th colspan="2"><?= money($total) ?></th></tr></table>
<p><a class="btn" href="/checkout.php">Proceed to checkout</a></p>
<?php endif; page_footer();
