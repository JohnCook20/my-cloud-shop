<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['uid'];
$orders = db_all('SELECT id,status,total,created_at,shipping_address FROM dbo.orders WHERE user_id=? ORDER BY id DESC', [$uid]);
$items = $hist = $pay = [];
foreach (db_all('SELECT oi.order_id,oi.product_name,oi.quantity,oi.unit_price FROM dbo.order_items oi JOIN dbo.orders o ON o.id=oi.order_id WHERE o.user_id=?', [$uid]) as $r) $items[$r['order_id']][] = $r;
foreach (db_all('SELECT h.order_id,h.status,h.changed_at FROM dbo.order_status_history h JOIN dbo.orders o ON o.id=h.order_id WHERE o.user_id=? ORDER BY h.id', [$uid]) as $r) $hist[$r['order_id']][] = $r;
foreach (db_all('SELECT p.order_id,p.method,p.masked_ref,p.reference FROM dbo.payments p JOIN dbo.orders o ON o.id=p.order_id WHERE o.user_id=?', [$uid]) as $r) $pay[$r['order_id']] = $r;
page_header('Orders');
?>
<h1>Your orders</h1>
<?php if (!$orders): ?><p>No orders yet. <a href="/">Start shopping</a></p><?php endif; ?>
<?php foreach ($orders as $o): ?>
<div class="panel">
  <h3>Order #<?= (int)$o['id'] ?> &middot; <span class="badge <?= e(strtok($o['status'], ' ')) ?> order-status" data-id="<?= (int)$o['id'] ?>"><?= e($o['status']) ?></span></h3>
  <p class="muted"><?= e(fmt_dt($o['created_at'])) ?> &middot; <?= money($o['total']) ?><?php if (isset($pay[$o['id']])): ?> &middot; paid via <?= e($pay[$o['id']]['method']) ?> (<?= e($pay[$o['id']]['masked_ref']) ?>), ref <?= e($pay[$o['id']]['reference']) ?><?php endif; ?></p>
  <ul><?php foreach ($items[$o['id']] ?? [] as $i): ?><li><?= (int)$i['quantity'] ?> &times; <?= e($i['product_name']) ?> (<?= money($i['unit_price']) ?>)</li><?php endforeach; ?></ul>
  <p class="muted small">Tracking: <?= e(implode(' → ', array_map(fn($h) => $h['status'], $hist[$o['id']] ?? []))) ?></p>
</div>
<?php endforeach; page_footer();
