<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        db_exec('UPDATE dbo.products SET is_active=0, updated_at=SYSUTCDATETIME() WHERE id=?', [$id]);
        audit('product_deleted', "product $id");
        flash('Product removed from the shop.');
    } else {
        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? -1);
        $stock = (int)($_POST['stock'] ?? -1);
        $img = trim($_POST['image_url'] ?? '');
        if ($name === '' || mb_strlen($name) > 150 || $price < 0 || $price > 100000 || $stock < 0) flash('Please check the name, price and stock values.', 'error');
        elseif ($img !== '' && !preg_match('#^(https://|/)#', $img)) flash('Image URL must start with https:// or /', 'error');
        else {
            $params = [$name, trim($_POST['description'] ?? '') ?: null, number_format($price, 2, '.', ''), $stock, trim($_POST['category'] ?? '') ?: null, $img ?: null];
            if ($id) {
                db_exec('UPDATE dbo.products SET name=?,description=?,price=?,stock=?,category=?,image_url=?,updated_at=SYSUTCDATETIME() WHERE id=?', array_merge($params, [$id]));
                audit('product_updated', "product $id");
            } else {
                db_exec('INSERT INTO dbo.products (name,description,price,stock,category,image_url) VALUES (?,?,?,?,?,?)', $params);
                audit('product_created', $name);
            }
            flash('Product saved.', 'ok');
        }
    }
    redirect('/admin/products.php');
}
$edit = isset($_GET['edit']) ? db_one('SELECT * FROM dbo.products WHERE id=?', [(int)$_GET['edit']]) : null;
$products = db_all('SELECT id,name,category,price,stock FROM dbo.products WHERE is_active=1 ORDER BY name');
page_header('Manage products');
?>
<h1>Manage products</h1>
<form class="panel" method="post"><?= csrf_field() ?>
<h3><?= $edit ? 'Edit product #' . (int)$edit['id'] : 'Add product' ?></h3>
<input type="hidden" name="id" value="<?= $edit ? (int)$edit['id'] : 0 ?>">
<label>Name</label><input type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required>
<label>Description</label><textarea name="description" rows="2"><?= e($edit['description'] ?? '') ?></textarea>
<div class="row"><div><label>Price (£)</label><input type="number" step="0.01" min="0" name="price" value="<?= e($edit['price'] ?? '') ?>" required></div>
<div><label>Stock</label><input type="number" min="0" name="stock" value="<?= e($edit['stock'] ?? 0) ?>" required></div>
<div><label>Category</label><input type="text" name="category" value="<?= e($edit['category'] ?? '') ?>"></div></div>
<label>Image URL (optional, https:// or /path)</label><input type="text" name="image_url" value="<?= e($edit['image_url'] ?? '') ?>">
<p><button class="btn">Save</button> <?php if ($edit): ?><a class="btn secondary" href="/admin/products.php">Cancel</a><?php endif; ?></p></form>
<table><tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr>
<?php foreach ($products as $p): ?><tr><td><?= (int)$p['id'] ?></td><td><?= e($p['name']) ?></td><td><?= e($p['category']) ?></td><td><?= money($p['price']) ?></td>
<td class="<?= $p['stock'] <= 5 ? 'lowstock' : '' ?>"><?= (int)$p['stock'] ?></td>
<td class="actions"><a class="btn secondary" href="/admin/products.php?edit=<?= (int)$p['id'] ?>">Edit</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn danger">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php page_footer();
