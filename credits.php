<?php
require 'includes/config.php'; require_login(); $title = 'Customer credits';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $amt = round((float)($_POST['amount'] ?? 0), 2);
    if ($amt <= 0) throw new Exception('Enter a payment amount above zero.');
    $pdo->beginTransaction();
    $c = q("SELECT * FROM credits WHERE id=? FOR UPDATE", [(int)$_POST['credit_id']])->fetch();
    if (!$c) throw new Exception('Credit record not found.');
    if ($c['balance'] <= 0) throw new Exception('This credit is already fully paid.');
    if ($amt > $c['balance'] + 0.001) throw new Exception('The payment ('.money($amt).') is more than the balance ('.money($c['balance']).').');
    q("INSERT INTO credit_payments(credit_id,amount,user_id) VALUES(?,?,?)", [$c['id'], $amt, $_SESSION['user']['id']]);
    $paid = round($c['amount_paid'] + $amt, 2); $bal = round($c['total_amount'] - $paid, 2); $st = $bal <= 0 ? 'Paid' : 'Partial';
    if ($bal < 0) $bal = 0;
    q("UPDATE credits SET amount_paid=?, balance=?, status=? WHERE id=?", [$paid, $bal, $st, $c['id']]);
    q("UPDATE sales SET amount_paid=amount_paid+?, payment_status=? WHERE id=?", [$amt, $st, $c['sale_id']]);
    $pdo->commit(); flash('Payment of '.money($amt).' recorded. Remaining balance: '.money($bal).'.');
  } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash(fail_msg($ex), 'error'); }
  redirect('credits.php'.(!empty($_POST['credit_id']) ? '?view='.(int)$_POST['credit_id'] : ''));
}
$f = $_GET['status'] ?? 'open';
$where = $f === 'paid' ? "c.status='Paid'" : ($f === 'all' ? '1=1' : "c.status<>'Paid'");
$rows = q("SELECT c.*,cu.name,cu.phone FROM credits c JOIN customers cu ON cu.id=c.customer_id WHERE $where ORDER BY c.id DESC")->fetchAll();
$owed = q("SELECT COALESCE(SUM(balance),0) FROM credits WHERE status<>'Paid'")->fetchColumn();
$view = (int)($_GET['view'] ?? 0); $hist = $view ? q("SELECT * FROM credit_payments WHERE credit_id=? ORDER BY id DESC", [$view])->fetchAll() : [];
include 'includes/header.php'; ?>
<div class="grid"><div class="stat bad"><small>Total owed by customers</small><b><?= money($owed) ?></b></div></div>
<div class="row noprint" style="margin-bottom:14px"><?php foreach (['open' => 'Outstanding', 'paid' => 'Fully paid', 'all' => 'All'] as $k => $v) echo '<a class="btn '.($f === $k ? '' : 'sec').' sm" href="?status='.$k.'">'.$v.'</a>'; ?></div>
<div class="card tw"><table><thead><tr><th>Customer</th><th>Sale</th><th class="r">Credit</th><th class="r">Paid</th><th class="r">Balance</th><th>Status</th><th style="min-width:250px">Record payment</th></tr></thead><tbody>
<?php foreach ($rows as $c): ?><tr><td><?= e($c['name']) ?><br><small class="muted"><?= e($c['phone']) ?></small></td><td>#<?= $c['sale_id'] ?></td><td class="r"><?= money($c['total_amount']) ?></td><td class="r"><?= money($c['amount_paid']) ?></td><td class="r"><b><?= money($c['balance']) ?></b></td>
<td><span class="badge <?= $c['status'] === 'Paid' ? 'b-ok' : ($c['status'] === 'Partial' ? 'b-warn' : 'b-bad') ?>"><?= e($c['status']) ?></span></td>
<td><?php if ($c['balance'] > 0): ?><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="credit_id" value="<?= $c['id'] ?>"><input type="number" step="0.01" min="0.01" max="<?= $c['balance'] ?>" name="amount" placeholder="Amount" required style="width:110px"><button class="sm" type="submit">Pay</button><a class="btn sec sm" href="?status=<?= e($f) ?>&view=<?= $c['id'] ?>">History</a></form>
<?php else: ?><a class="btn sec sm" href="?status=<?= e($f) ?>&view=<?= $c['id'] ?>">History</a><?php endif; ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="muted">Nothing to show here.</td></tr>'; ?></tbody></table></div>
<?php if ($view): ?><div class="card"><h2>Payment history for credit #<?= $view ?></h2><table><thead><tr><th>Date</th><th class="r">Amount</th></tr></thead><tbody>
<?php foreach ($hist as $h) echo '<tr><td>'.e($h['paid_at']).'</td><td class="r">'.money($h['amount']).'</td></tr>'; if (!$hist) echo '<tr><td colspan="2" class="muted">No repayments yet.</td></tr>'; ?></tbody></table></div><?php endif; ?>
<?php include 'includes/footer.php'; ?>
