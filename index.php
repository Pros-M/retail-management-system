<?php
require 'includes/config.php'; require_login(); $title = 'Dashboard';
$net = fn($from) => q("SELECT (SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(sale_date)>=?) - (SELECT COALESCE(SUM(refund_amount),0) FROM returns WHERE DATE(return_date)>=?)", [$from, $from])->fetchColumn();
$today = date('Y-m-d'); $month = date('Y-m-01');
$low = q("SELECT * FROM products WHERE stock<=reorder_level ORDER BY stock")->fetchAll();
$recent = q("SELECT s.*,c.name cname FROM sales s LEFT JOIN customers c ON c.id=s.customer_id ORDER BY s.id DESC LIMIT 8")->fetchAll();
$cards = [
 ['Sales today', money($net($today)), ''], ['Sales this month', money($net($month)), ''],
 ['Purchases this month', money(q("SELECT COALESCE(SUM(total),0) FROM purchases WHERE purchase_date>=?", [$month])->fetchColumn()), ''],
 ['Expenses this month', money(q("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date>=?", [$month])->fetchColumn()), ''],
 ['Customers owe you', money(q("SELECT COALESCE(SUM(balance),0) FROM credits WHERE status<>'Paid'")->fetchColumn()), 'bad'],
 ['Stock value (at cost)', money(q("SELECT COALESCE(SUM(stock*buying_price),0) FROM products")->fetchColumn()), ''],
 ['Products', q("SELECT COUNT(*) FROM products")->fetchColumn(), ''], ['Low-stock products', count($low), $low ? 'warn' : ''],
];
include 'includes/header.php'; ?>
<div class="grid"><?php foreach ($cards as $c): ?><div class="stat <?= $c[2] ?>"><small><?= e($c[0]) ?></small><b><?= e($c[1]) ?></b></div><?php endforeach; ?></div>
<div class="two">
<div class="card"><h2>Recent sales</h2><div class="tw"><table><thead><tr><th>#</th><th>Date</th><th>Customer</th><th class="r">Total</th><th>Status</th></tr></thead><tbody>
<?php foreach ($recent as $s): ?><tr><td><?= $s['id'] ?></td><td><?= e(date('d M H:i', strtotime($s['sale_date']))) ?></td><td><?= e($s['cname'] ?: 'Walk-in') ?></td><td class="r"><?= money($s['total']) ?></td>
<td><span class="badge <?= $s['payment_status'] === 'Paid' ? 'b-ok' : 'b-warn' ?>"><?= e($s['payment_status']) ?></span></td></tr>
<?php endforeach; if (!$recent) echo '<tr><td colspan="5" class="muted">No sales yet. Record your first sale from “New sale”.</td></tr>'; ?></tbody></table></div></div>
<div class="card"><h2>Low stock</h2><?php if (!$low) echo '<p class="muted">All products are well stocked.</p>'; ?>
<table><tbody><?php foreach ($low as $p): ?><tr><td><?= e($p['name']) ?></td><td class="r"><span class="badge <?= $p['stock'] == 0 ? 'b-bad' : 'b-warn' ?>"><?= $p['stock'] ?> left</span></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<?php include 'includes/footer.php'; ?>
