<?php
require 'includes/config.php'; require_login(); $title = 'Customers'; $admin = $_SESSION['user']['role'] === 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (($_POST['action'] ?? '') === 'delete') { if (!$admin) throw new Exception('Only an administrator can delete customers.'); q("DELETE FROM customers WHERE id=?", [$_POST['id']]); flash('Customer deleted.'); }
    else {
      $d = [trim($_POST['name']), trim($_POST['phone']), trim($_POST['id_number']), trim($_POST['address'])];
      if ($d[0] === '') throw new Exception('Enter the customer name.');
      if (!empty($_POST['id'])) q("UPDATE customers SET name=?,phone=?,id_number=?,address=? WHERE id=?", [...$d, $_POST['id']]);
      else q("INSERT INTO customers(name,phone,id_number,address) VALUES(?,?,?,?)", $d);
      flash('Customer saved.');
    }
  } catch (Exception $ex) { flash(fail_msg($ex), 'error'); }
  redirect('customers.php');
}
$edit = isset($_GET['edit']) ? q("SELECT * FROM customers WHERE id=?", [$_GET['edit']])->fetch() : null;
$rows = q("SELECT c.*, COALESCE((SELECT SUM(balance) FROM credits WHERE customer_id=c.id AND status<>'Paid'),0) owed FROM customers c ORDER BY c.name")->fetchAll();
include 'includes/header.php'; ?>
<div class="card"><h2><?= $edit ? 'Edit customer' : 'Add a customer' ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
<div><label>Name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
<div><label>Phone</label><input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
<div><label>ID number</label><input name="id_number" value="<?= e($edit['id_number'] ?? '') ?>"></div>
<div><label>Address</label><input name="address" value="<?= e($edit['address'] ?? '') ?>"></div>
<div class="row"><button type="submit">Save customer</button><?php if ($edit) echo '<a class="btn sec" href="customers.php">Cancel</a>'; ?></div></form></div>
<div class="card tw"><table><thead><tr><th>Name</th><th>Phone</th><th>Address</th><th class="r">Owes</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['phone']) ?></td><td><?= e($c['address']) ?></td>
<td class="r"><?= $c['owed'] > 0 ? '<span class="badge b-bad">'.money($c['owed']).'</span>' : '<span class="muted">—</span>' ?></td>
<td class="r row" style="justify-content:flex-end"><a class="btn sec sm" href="?edit=<?= $c['id'] ?>">Edit</a>
<?php if ($admin): ?><form method="post" data-confirm="Delete this customer?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn danger sm" type="submit">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="muted">No customers yet.</td></tr>'; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>
