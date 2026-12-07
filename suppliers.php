<?php
require 'includes/config.php'; require_admin(); $title = 'Suppliers';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (($_POST['action'] ?? '') === 'delete') { q("DELETE FROM suppliers WHERE id=?", [$_POST['id']]); flash('Supplier deleted.'); }
    else {
      $d = [trim($_POST['name']), trim($_POST['phone']), trim($_POST['address'])];
      if ($d[0] === '') throw new Exception('Enter the supplier name.');
      if (!empty($_POST['id'])) q("UPDATE suppliers SET name=?,phone=?,address=? WHERE id=?", [...$d, $_POST['id']]);
      else q("INSERT INTO suppliers(name,phone,address) VALUES(?,?,?)", $d);
      flash('Supplier saved.');
    }
  } catch (Exception $ex) { flash(fail_msg($ex), 'error'); }
  redirect('suppliers.php');
}
$edit = isset($_GET['edit']) ? q("SELECT * FROM suppliers WHERE id=?", [$_GET['edit']])->fetch() : null;
$rows = q("SELECT s.*, COALESCE((SELECT SUM(total) FROM purchases WHERE supplier_id=s.id),0) bought FROM suppliers s ORDER BY s.name")->fetchAll();
include 'includes/header.php'; ?>
<div class="card"><h2><?= $edit ? 'Edit supplier' : 'Add a supplier' ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<div><label>Name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
<div><label>Phone</label><input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
<div><label>Address</label><input name="address" value="<?= e($edit['address'] ?? '') ?>"></div>
<div class="row"><button type="submit">Save supplier</button><?php if ($edit) echo '<a class="btn sec" href="suppliers.php">Cancel</a>'; ?></div></form></div>
<div class="card tw"><table><thead><tr><th>Name</th><th>Phone</th><th>Address</th><th class="r">Total bought</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= e($s['phone']) ?></td><td><?= e($s['address']) ?></td><td class="r"><?= money($s['bought']) ?></td>
<td class="r row" style="justify-content:flex-end"><a class="btn sec sm" href="?edit=<?= $s['id'] ?>">Edit</a>
<form method="post" data-confirm="Delete this supplier?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn danger sm" type="submit">Delete</button></form></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="muted">No suppliers yet.</td></tr>'; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>
