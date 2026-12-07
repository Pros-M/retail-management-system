<?php
require 'includes/config.php'; require_admin(); $title = 'Expenses';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (($_POST['action'] ?? '') === 'delete') { q("DELETE FROM expenses WHERE id=?", [$_POST['id']]); flash('Expense deleted.'); }
    else {
      $amt = round((float)$_POST['amount'], 2);
      if ($amt <= 0 || trim($_POST['category']) === '') throw new Exception('Enter a category and an amount above zero.');
      q("INSERT INTO expenses(category,description,amount,expense_date,user_id) VALUES(?,?,?,?,?)", [trim($_POST['category']), trim($_POST['description']), $amt, $_POST['expense_date'], $_SESSION['user']['id']]);
      flash('Expense saved.');
    }
  } catch (Exception $ex) { flash(fail_msg($ex), 'error'); }
  redirect('expenses.php');
}
$rows = q("SELECT * FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 100")->fetchAll();
$month = q("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date>=?", [date('Y-m-01')])->fetchColumn();
include 'includes/header.php'; ?>
<div class="grid"><div class="stat warn"><small>Spent this month</small><b><?= money($month) ?></b></div></div>
<div class="card"><h2>Add an expense</h2><form method="post" class="form"><?= csrf_field() ?>
<div><label>Category</label><input name="category" list="cats" required placeholder="e.g. Rent"><datalist id="cats"><option>Rent</option><option>Electricity</option><option>Transport</option><option>Salaries</option><option>Internet</option><option>Maintenance</option><option>Other</option></datalist></div>
<div><label>Description</label><input name="description"></div>
<div><label>Amount</label><input type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label>Date</label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required></div>
<div><button type="submit">Save expense</button></div></form></div>
<div class="card tw"><table><thead><tr><th>Date</th><th>Category</th><th>Description</th><th class="r">Amount</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['expense_date']) ?></td><td><?= e($r['category']) ?></td><td><?= e($r['description']) ?></td><td class="r"><?= money($r['amount']) ?></td>
<td class="r"><form method="post" data-confirm="Delete this expense?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn danger sm" type="submit">Delete</button></form></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="5" class="muted">No expenses recorded yet.</td></tr>'; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>
