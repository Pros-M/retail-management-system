<?php
require 'includes/config.php'; require_admin(); $title = 'Purchases from suppliers';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $qty = (int)$_POST['quantity']; $cost = round((float)$_POST['unit_cost'], 2);
    if ($qty <= 0 || $cost < 0 || empty($_POST['supplier_id']) || empty($_POST['product_id'])) throw new Exception('Choose a supplier and product, and enter a valid quantity and cost.');
    $pdo->beginTransaction();
    q("INSERT INTO purchases(supplier_id,product_id,quantity,unit_cost,total,purchase_date,user_id) VALUES(?,?,?,?,?,?,?)",
      [$_POST['supplier_id'], $_POST['product_id'], $qty, $cost, round($qty * $cost, 2), $_POST['purchase_date'], $_SESSION['user']['id']]);
    q("UPDATE products SET stock=stock+?, buying_price=? WHERE id=?", [$qty, $cost, $_POST['product_id']]);
    $pdo->commit(); flash('Purchase recorded and stock updated.');
  } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash(fail_msg($ex), 'error'); }
  redirect('purchases.php');
}
$sup = q("SELECT id,name FROM suppliers ORDER BY name")->fetchAll(); $prod = q("SELECT id,name,buying_price FROM products ORDER BY name")->fetchAll();
$rows = q("SELECT pu.*,s.name sname,p.name pname FROM purchases pu JOIN suppliers s ON s.id=pu.supplier_id JOIN products p ON p.id=pu.product_id ORDER BY pu.id DESC LIMIT 100")->fetchAll();
include 'includes/header.php'; ?>
<div class="card"><h2>Record a purchase</h2><form method="post" class="form"><?= csrf_field() ?>
<div><label>Supplier</label><select name="supplier_id" required><option value="">Choose…</option><?php foreach ($sup as $s) echo '<option value="'.$s['id'].'">'.e($s['name']).'</option>'; ?></select></div>
<div><label>Product</label><select name="product_id" required><option value="">Choose…</option><?php foreach ($prod as $p) echo '<option value="'.$p['id'].'">'.e($p['name']).'</option>'; ?></select></div>
<div><label>Quantity</label><input type="number" min="1" name="quantity" required></div>
<div><label>Cost per unit</label><input type="number" step="0.01" min="0" name="unit_cost" required></div>
<div><label>Date</label><input type="date" name="purchase_date" value="<?= date('Y-m-d') ?>" required></div>
<div><button type="submit">Save purchase</button></div></form></div>
<div class="card tw"><table><thead><tr><th>Date</th><th>Supplier</th><th>Product</th><th class="r">Qty</th><th class="r">Unit cost</th><th class="r">Total</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['purchase_date']) ?></td><td><?= e($r['sname']) ?></td><td><?= e($r['pname']) ?></td><td class="r"><?= $r['quantity'] ?></td><td class="r"><?= money($r['unit_cost']) ?></td><td class="r"><?= money($r['total']) ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="6" class="muted">No purchases recorded yet.</td></tr>'; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>
