<?php
require 'includes/config.php'; require_admin(); $title = 'Products & inventory';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (($_POST['action'] ?? '') === 'delete') { q("DELETE FROM products WHERE id=?", [$_POST['id']]); flash('Product deleted.'); }
    else {
      $d = [trim($_POST['name']), trim($_POST['category']), (float)$_POST['buying_price'], (float)$_POST['selling_price'], (int)$_POST['reorder_level']];
      if ($d[0] === '' || $d[2] < 0 || $d[3] < 0) throw new Exception('Enter a product name and valid prices.');
      if (!empty($_POST['id'])) q("UPDATE products SET name=?,category=?,buying_price=?,selling_price=?,reorder_level=? WHERE id=?", [...$d, $_POST['id']]);
      else q("INSERT INTO products(name,category,buying_price,selling_price,reorder_level,stock) VALUES(?,?,?,?,?,?)", [...$d, max(0, (int)$_POST['stock'])]);
      flash('Product saved.');
    }
  } catch (Exception $ex) { flash(fail_msg($ex), 'error'); }
  redirect('products.php');
}
$edit = isset($_GET['edit']) ? q("SELECT * FROM products WHERE id=?", [$_GET['edit']])->fetch() : null;
$rows = q("SELECT * FROM products ORDER BY name")->fetchAll();
include 'includes/header.php'; ?>
<div class="card"><h2><?= $edit ? 'Edit product' : 'Add a product' ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<div><label>Name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
<div><label>Category</label><input name="category" value="<?= e($edit['category'] ?? '') ?>"></div>
<div><label>Buying price</label><input type="number" step="0.01" min="0" name="buying_price" required value="<?= e($edit['buying_price'] ?? '') ?>"></div>
<div><label>Selling price</label><input type="number" step="0.01" min="0" name="selling_price" required value="<?= e($edit['selling_price'] ?? '') ?>"></div>
<?php if (!$edit): ?><div><label>Opening stock</label><input type="number" min="0" name="stock" value="0"></div><?php endif; ?>
<div><label>Low-stock alert at</label><input type="number" min="0" name="reorder_level" value="<?= e($edit['reorder_level'] ?? 5) ?>"></div>
<div class="row"><button type="submit">Save product</button><?php if ($edit) echo '<a class="btn sec" href="products.php">Cancel</a>'; ?></div></form></div>
<div class="card tw"><table><thead><tr><th>Product</th><th>Category</th><th class="r">Buy</th><th class="r">Sell</th><th class="r">Stock</th><th class="r">Value</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= e($p['category']) ?></td><td class="r"><?= money($p['buying_price']) ?></td><td class="r"><?= money($p['selling_price']) ?></td>
<td class="r"><span class="badge <?= $p['stock'] <= $p['reorder_level'] ? 'b-warn' : 'b-ok' ?>"><?= $p['stock'] ?></span></td><td class="r"><?= money($p['stock'] * $p['buying_price']) ?></td>
<td class="r row" style="justify-content:flex-end"><a class="btn sec sm" href="?edit=<?= $p['id'] ?>">Edit</a>
<form method="post" data-confirm="Delete this product?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="danger sm btn" type="submit">Delete</button></form></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="muted">No products yet. Add your first one above.</td></tr>'; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>
