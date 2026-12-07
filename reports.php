<?php
require 'includes/config.php'; require_admin(); $title = 'Reports & income statement';
$from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
$v = fn($sql) => (float)q($sql, [$from, $to])->fetchColumn();
$gross  = $v("SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?");
$ret    = $v("SELECT COALESCE(SUM(refund_amount),0) FROM returns WHERE DATE(return_date) BETWEEN ? AND ?");
$net    = $gross - $ret;
$costS  = $v("SELECT COALESCE(SUM(si.quantity*si.unit_cost),0) FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE DATE(s.sale_date) BETWEEN ? AND ?");
$costR  = $v("SELECT COALESCE(SUM(r.quantity*si.unit_cost),0) FROM returns r JOIN sale_items si ON si.sale_id=r.sale_id AND si.product_id=r.product_id WHERE DATE(r.return_date) BETWEEN ? AND ?");
$cogs   = $costS - $costR; $gp = $net - $cogs;
$exp    = $v("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?"); $np = $gp - $exp;
$purch  = $v("SELECT COALESCE(SUM(total),0) FROM purchases WHERE purchase_date BETWEEN ? AND ?");
$repaid = $v("SELECT COALESCE(SUM(amount),0) FROM credit_payments WHERE DATE(paid_at) BETWEEN ? AND ?");
$owed   = (float)q("SELECT COALESCE(SUM(balance),0) FROM credits WHERE status<>'Paid'")->fetchColumn();
$stockV = (float)q("SELECT COALESCE(SUM(stock*buying_price),0) FROM products")->fetchColumn();
$top = q("SELECT p.name, SUM(si.quantity) qty, SUM(si.quantity*si.unit_price) rev FROM sale_items si JOIN sales s ON s.id=si.sale_id JOIN products p ON p.id=si.product_id WHERE DATE(s.sale_date) BETWEEN ? AND ? GROUP BY p.id ORDER BY qty DESC LIMIT 8", [$from, $to])->fetchAll();
$exr = q("SELECT category, SUM(amount) t FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY category ORDER BY t DESC", [$from, $to])->fetchAll();
include 'includes/header.php'; ?>
<form method="get" class="card form noprint"><div><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div><div><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
<div class="row"><button type="submit">Show report</button><button type="button" class="sec" onclick="window.print()" style="background:#e3ece9;color:#1f2d2b">Print</button></div></form>
<div class="two"><div class="card"><h2>Income statement <small class="muted"><?= e($from) ?> to <?= e($to) ?></small></h2><table><tbody>
<tr><td>Sales</td><td class="r"><?= money($gross) ?></td></tr><tr><td>Less: returns</td><td class="r">−<?= money($ret) ?></td></tr>
<tr><th>Net sales</th><th class="r"><?= money($net) ?></th></tr><tr><td>Cost of goods sold</td><td class="r">−<?= money($cogs) ?></td></tr>
<tr><th>Gross profit</th><th class="r"><?= money($gp) ?></th></tr><tr><td>Operating expenses</td><td class="r">−<?= money($exp) ?></td></tr>
<tr><th>Net <?= $np >= 0 ? 'profit' : 'loss' ?></th><th class="r" style="color:<?= $np >= 0 ? '#15803d' : '#b91c1c' ?>"><?= money($np) ?></th></tr></tbody></table>
<p class="muted">Credit sales count as sales even before the customer pays.</p></div>
<div class="card"><h2>Cash & position</h2><table><tbody>
<tr><td>Purchases in period</td><td class="r"><?= money($purch) ?></td></tr><tr><td>Credit repayments received</td><td class="r"><?= money($repaid) ?></td></tr>
<tr><td>Customers currently owe</td><td class="r"><?= money($owed) ?></td></tr><tr><td>Stock value (at cost)</td><td class="r"><?= money($stockV) ?></td></tr></tbody></table></div></div>
<div class="two"><div class="card tw"><h2>Best-selling products</h2><table><thead><tr><th>Product</th><th class="r">Qty sold</th><th class="r">Revenue</th></tr></thead><tbody>
<?php foreach ($top as $t) echo '<tr><td>'.e($t['name']).'</td><td class="r">'.$t['qty'].'</td><td class="r">'.money($t['rev']).'</td></tr>'; if (!$top) echo '<tr><td colspan="3" class="muted">No sales in this period.</td></tr>'; ?></tbody></table></div>
<div class="card tw"><h2>Expenses by category</h2><table><tbody><?php foreach ($exr as $x) echo '<tr><td>'.e($x['category']).'</td><td class="r">'.money($x['t']).'</td></tr>'; if (!$exr) echo '<tr><td class="muted">No expenses in this period.</td></tr>'; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
