<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['uid'];

function luhn_ok(string $n): bool {
    $sum = 0; $alt = false;
    for ($i = strlen($n) - 1; $i >= 0; $i--) {
        $d = (int)$n[$i];
        if ($alt) { $d *= 2; if ($d > 9) $d -= 9; }
        $sum += $d; $alt = !$alt;
    }
    return $sum % 10 === 0;
}
// Simulated payment gateway: validates input, returns [approved, masked reference, message]. Nothing sensitive is stored or logged.
function simulate_payment(string $method, array $in): array {
    if ($method === 'card') {
        $num = preg_replace('/\D/', '', (string)($in['card_number'] ?? ''));
        if (strlen($num) < 13 || strlen($num) > 19 || !luhn_ok($num)) throw new UserError('Card number is not valid.');
        if (!preg_match('#^(\d{2})\s*/\s*(\d{2})$#', trim((string)($in['card_expiry'] ?? '')), $m) || (int)$m[1] < 1 || (int)$m[1] > 12) throw new UserError('Expiry must be in MM/YY format.');
        if ((2000 + (int)$m[2]) * 100 + (int)$m[1] < (int)date('Y') * 100 + (int)date('n')) throw new UserError('That card has expired.');
        if (!preg_match('/^\d{3,4}$/', (string)($in['card_cvc'] ?? ''))) throw new UserError('Security code must be 3 or 4 digits.');
        $mask = '**** **** **** ' . substr($num, -4);
        if ($num === '4000000000000002') return [false, $mask, 'Card declined (simulated issuer decline).'];
        return [true, $mask, 'Approved'];
    }
    if ($method === 'wallet') {
        $w = trim((string)($in['wallet_id'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._@-]{4,60}$/', $w)) throw new UserError('Wallet ID must be 4-60 letters, numbers or . _ @ -');
        $mask = substr($w, 0, 2) . '***';
        if (stripos($w, 'fail') === 0) return [false, $mask, 'Wallet payment declined (simulated).'];
        return [true, $mask, 'Approved'];
    }
    if ($method === 'bank') {
        $sort = preg_replace('/\D/', '', (string)($in['sort_code'] ?? ''));
        $acct = preg_replace('/\D/', '', (string)($in['account_no'] ?? ''));
        if (strlen($sort) !== 6 || strlen($acct) !== 8) throw new UserError('Enter a 6-digit sort code and 8-digit account number.');
        return [true, '**-**-** ****' . substr($acct, -4), 'Approved'];
    }
    throw new UserError('Please choose a payment method.');
}

$items = db_all('SELECT c.product_id,c.quantity,p.name,p.price FROM dbo.cart_items c JOIN dbo.products p ON p.id=c.product_id WHERE c.user_id=? AND p.is_active=1 ORDER BY p.name', [$uid]);
if (!$items) { flash('Your cart is empty.'); redirect('/cart.php'); }
$total = 0;
foreach ($items as $i) $total += $i['price'] * $i['quantity'];
$total = round($total, 2);
$methods = db_all('SELECT code,label FROM dbo.payment_methods WHERE is_active=1 ORDER BY label');
$validCodes = array_column($methods, 'code');
$error = '';
$addr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $addr = trim($_POST['address'] ?? '');
    $method = (string)($_POST['method'] ?? '');
    try {
        if (mb_strlen($addr) < 10 || mb_strlen($addr) > 300) throw new UserError('Please enter a delivery address (10-300 characters).');
        if (!in_array($method, $validCodes, true)) throw new UserError('Please choose a payment method.');
        [$approved, $masked, $msg] = simulate_payment($method, $_POST);
        if (!$approved) { audit('payment_declined', $method); throw new UserError($msg); }

        $ref = 'VP-' . strtoupper(bin2hex(random_bytes(5)));
        $conn = db();
        sqlsrv_begin_transaction($conn);
        try {
            $oid = (int)db_one("INSERT INTO dbo.orders (user_id,total,status,shipping_address) OUTPUT INSERTED.id AS id VALUES (?,?,'Paid',?)", [$uid, $total, $addr])['id'];
            foreach ($items as $i) {
                // Atomic stock decrement: fails (0 rows) if someone else bought the last unit first.
                if (db_exec('UPDATE dbo.products SET stock=stock-?, updated_at=SYSUTCDATETIME() WHERE id=? AND stock>=?', [$i['quantity'], $i['product_id'], $i['quantity']]) === 0)
                    throw new UserError('Sorry, "' . $i['name'] . '" no longer has enough stock.');
                db_exec('INSERT INTO dbo.order_items (order_id,product_id,product_name,unit_price,quantity) VALUES (?,?,?,?,?)', [$oid, $i['product_id'], $i['name'], $i['price'], $i['quantity']]);
            }
            db_exec('INSERT INTO dbo.payments (order_id,method,status,masked_ref,reference,amount) VALUES (?,?,?,?,?,?)', [$oid, $method, 'Approved', $masked, $ref, $total]);
            db_exec("INSERT INTO dbo.order_status_history (order_id,status,changed_by) VALUES (?,'Paid',?)", [$oid, $uid]);
            db_exec('DELETE FROM dbo.cart_items WHERE user_id=?', [$uid]);
            sqlsrv_commit($conn);
        } catch (Throwable $t) {
            sqlsrv_rollback($conn);
            throw $t;
        }
        audit('order_placed', "order $oid");
        flash("Order #$oid placed. Payment reference $ref (virtual payment).", 'ok');
        redirect('/orders.php');
    } catch (UserError $ex) {
        $error = $ex->getMessage();
    } catch (RuntimeException $ex) {
        $error = 'We could not complete your order. Please try again.';
    }
}
page_header('Checkout');
?>
<h1>Checkout</h1>
<div class="flash">Virtual payments only: no real money moves. Do not enter a real card. Test card <code>4242 4242 4242 4242</code> approves, <code>4000 0000 0000 0002</code> is declined, any future expiry, any 3-digit code.</div>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<div class="panel"><table><tr><th>Item</th><th>Qty</th><th>Subtotal</th></tr>
<?php foreach ($items as $i): ?><tr><td><?= e($i['name']) ?></td><td><?= (int)$i['quantity'] ?></td><td><?= money($i['price'] * $i['quantity']) ?></td></tr><?php endforeach; ?>
<tr><th colspan="2">Total</th><th><?= money($total) ?></th></tr></table></div>
<form class="panel" method="post"><?= csrf_field() ?>
<label>Delivery address</label><textarea name="address" rows="3" required><?= e($addr) ?></textarea>
<fieldset><legend>Payment method</legend>
<?php foreach ($methods as $m): ?><div class="radio"><label><input type="radio" name="method" value="<?= e($m['code']) ?>" <?= (($_POST['method'] ?? 'card') === $m['code']) ? 'checked' : '' ?>> <?= e($m['label']) ?></label></div><?php endforeach; ?>
</fieldset>
<fieldset><legend>Virtual card</legend>
<label>Card number</label><input type="text" name="card_number" inputmode="numeric" autocomplete="off" maxlength="23">
<div class="row"><div><label>Expiry (MM/YY)</label><input type="text" name="card_expiry" autocomplete="off" maxlength="5"></div>
<div><label>Security code</label><input type="text" name="card_cvc" autocomplete="off" maxlength="4"></div></div></fieldset>
<fieldset><legend>Virtual wallet</legend><label>Wallet ID</label><input type="text" name="wallet_id" autocomplete="off" maxlength="60"></fieldset>
<fieldset><legend>Virtual bank transfer</legend><label>Sort code (6 digits)</label><input type="text" name="sort_code" autocomplete="off" maxlength="8">
<label>Account number (8 digits)</label><input type="text" name="account_no" autocomplete="off" maxlength="8"></fieldset>
<button class="btn">Pay <?= money($total) ?></button></form>
<?php page_footer();
