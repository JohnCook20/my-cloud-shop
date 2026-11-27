<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$statuses = ['Pending', 'Paid', 'Processing', 'Shipped', 'Out for delivery', 'Delivered', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $oid = (int)($_POST['order_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    if (in_array($status, $statuses, true)) {
        try {
            db_exec('EXEC dbo.usp_UpdateOrderStatus @order_id=?, @status=?, @changed_by=?', [$oid, $status, $_SESSION['uid']]);
            audit('order_status', "order $oid -> $status");
            flash("Order #$oid is now '$status'.", 'ok');
        } catch (RuntimeException $ex) { flash('Could not update that order.', 'error'); }
    }
    redirect('/admin/orders.php');
}
$orders = db_all('SELECT TOP 100 o.id,o.status,o.total,o.created_at,u.email FROM dbo.orders o JOIN dbo.shopusers u ON u.id=o.user_id ORDER BY o.id DESC');
page_header('All orders');
?>
<h1>All orders</h1>
<table><tr><th>#</th><th>Customer</th><th>Total</th><th>Placed</th><th>Status</th></tr>
<?php foreach ($orders as $o): ?><tr><td><?= (int)$o['id'] ?></td><td><?= e($o['email']) ?></td><td><?= money($o['total']) ?></td><td><?= e(fmt_dt($o['created_at'])) ?></td>
<td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
<select name="status"><?php foreach ($statuses as $s): ?><option <?= $s === $o['status'] ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
<button class="btn secondary">Update</button></form></td></tr>
<?php endforeach; ?></table>
<?php page_footer();
