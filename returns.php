<?php
require 'includes/config.php'; require_login(); $title = 'Returns';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $sid = (int)$_POST['sale_id'];
  try {
    $pid = (int)$_POST['product_id']; $n = (int)$_POST['quantity'];
    if ($n <= 0) throw new Exception('Enter a quantity above zero.');
    $pdo->beginTransaction();
    $it = q("SELECT si.quantity,si.unit_price,(SELECT COALESCE(SUM(quantity),0) FROM returns r WHERE r.sale_id=si.sale_id AND r.product_id=si.product_id) rq
             FROM sale_items si WHERE si.sale_id=? AND si.product_id=? FOR UPDATE", [$sid, $pid])->fetch();
    if (!$it) throw new Exception('That product was not part of this sale.');
    if ($n > $it['quantity'] - $it['rq']) throw new Exception('You can return at most '.($it['quantity'] - $it['rq']).' of this product.');
    $refund = round($n * $it['unit_price'], 2);
    q("INSERT INTO returns(sale_id,product_id,quantity,refund_amount,reason,user_id) VALUES(?,?,?,?,?,?)", [$sid, $pid, $n, $refund, trim($_POST['reason']), $_SESSION['user']['id']]);
    q("UPDATE products SET stock=stock+? WHERE id=?", [$n, $pid]);
    $note = '';
    $c = q("SELECT * FROM credits WHERE sale_id=? FOR UPDATE", [$sid])->fetch();
    if ($c && $c['balance'] > 0) {            // returned goods first reduce what the customer still owes
      $adj = min($refund, $c['balance']); $bal = round($c['balance'] - $adj, 2); $tot = round($c['total_amount'] - $adj, 2);
      $st = $bal <= 0 ? 'Paid' : ($c['amount_paid'] > 0 ? 'Partial' : 'Unpaid');
      q("UPDATE credits SET total_amount=?, balance=?, status=? WHERE id=?", [$tot, $bal, $st, $c['id']]);
      q("UPDATE sales SET payment_status=? WHERE id=?", [$st, $sid]);
      $note = ' '.money($adj).' was deducted from the customer’s credit balance'.($refund > $adj ? '; refund the remaining '.money($refund - $adj).' in cash.' : '.');
    } else $note = ' Refund the customer '.money($refund).'.';
    $pdo->commit(); flash('Return recorded and stock updated.'.$note);
  } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash(fail_msg($ex), 'error'); }
  redirect('returns.php?sale='.$sid);
}
$sale = null; $items = [];
if (!empty($_GET['sale'])) {
  $sale = q("SELECT s.*,c.name cname FROM sales s LEFT JOIN customers c ON c.id=s.customer_id WHERE s.id=?", [(int)$_GET['sale']])->fetch();
  if ($sale) $items = q("SELECT si.*,p.name,(SELECT COALESCE(SUM(quantity),0) FROM returns r WHERE r.sale_id=si.sale_id AND r.product_id=si.product_id) rq FROM sale_items si JOIN products p ON p.id=si.product_id WHERE si.sale_id=?", [$sale['id']])->fetchAll();
  else flash('Sale not found.', 'error');
}
$rows = q("SELECT r.*,p.name FROM returns r JOIN products p ON p.id=r.product_id ORDER BY r.id DESC LIMIT 30")->fetchAll();
include 'includes/header.php'; ?>
<div class="card"><h2>Find the original sale</h2><form method="get" class="row"><div><label>Sale number</label><input type="number" min="1" name="sale" required value="<?= e($_GET['sale'] ?? '') ?>"></div><div style="align-self:flex-end"><button type="submit">Find sale</button></div></form></div>
<?php if ($sale): ?><div class="card"><h2>Sale #<?= $sale['id'] ?> – <?= e($sale['cname'] ?: 'Walk-in') ?>, <?= money($sale['total']) ?></h2><table><thead><tr><th>Product</th><th class="r">Sold</th><th class="r">Returned</th><th class="r">Price</th><th>Return</th></tr></thead><tbody>
<?php foreach ($items as $i): $left = $i['quantity'] - $i['rq']; ?><tr><td><?= e($i['name']) ?></td><td class="r"><?= $i['quantity'] ?></td><td class="r"><?= $i['rq'] ?></td><td class="r"><?= money($i['unit_price']) ?></td>
<td><?php if ($left > 0): ?><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="sale_id" value="<?= $sale['id'] ?>"><input type="hidden" name="product_id" value="<?= $i['product_id'] ?>">
<input type="number" name="quantity" min="1" max="<?= $left ?>" value="1" style="width:80px" required><input name="reason" placeholder="Reason" style="width:180px"><button class="sm" type="submit">Return</button></form><?php else: ?><span class="muted">Fully returned</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<div class="card tw"><h2>Recent returns</h2><table><thead><tr><th>Date</th><th>Sale</th><th>Product</th><th class="r">Qty</th><th class="r">Refund value</th><th>Reason</th></tr></thead><tbody>
<?php foreach ($rows as $r) echo '<tr><td>'.e($r['return_date']).'</td><td>#'.$r['sale_id'].'</td><td>'.e($r['name']).'</td><td class="r">'.$r['quantity'].'</td><td class="r">'.money($r['refund_amount']).'</td><td>'.e($r['reason']).'</td></tr>'; if (!$rows) echo '<tr><td colspan="6" class="muted">No returns recorded.</td></tr>'; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>
