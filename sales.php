<?php
require 'includes/config.php'; require_login(); $title = 'New sale';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $cart = json_decode($_POST['cart'] ?? '[]', true) ?: [];
    $want = [];                                   // merge duplicate products
    foreach ($cart as $c) { $id = (int)($c['id'] ?? 0); $n = (int)($c['qty'] ?? 0); if ($id && $n > 0) $want[$id] = ($want[$id] ?? 0) + $n; }
    if (!$want) throw new Exception('The cart is empty. Add at least one product.');
    $type = ($_POST['payment_type'] ?? '') === 'credit' ? 'credit' : 'cash';
    $cust = (int)($_POST['customer_id'] ?? 0) ?: null;
    $pdo->beginTransaction();
    $lines = []; $total = 0;
    foreach ($want as $id => $n) {
      $p = q("SELECT * FROM products WHERE id=? FOR UPDATE", [$id])->fetch();
      if (!$p) throw new Exception('A product in the cart no longer exists.');
      if ($p['stock'] < $n) throw new Exception("Not enough stock for {$p['name']} (only {$p['stock']} available).");
      $lines[] = [$p, $n]; $total += $n * $p['selling_price'];
    }
    $total = round($total, 2);
    if ($type === 'credit') {
      if (!$cust) throw new Exception('Choose a customer for a credit sale.');
      $paid = round(max(0, min((float)($_POST['amount_paid'] ?? 0), $total)), 2);
    } else $paid = $total;
    $status = $paid >= $total ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid');
    q("INSERT INTO sales(customer_id,user_id,total,amount_paid,payment_type,payment_status) VALUES(?,?,?,?,?,?)", [$cust, $_SESSION['user']['id'], $total, $paid, $type, $status]);
    $sid = $pdo->lastInsertId();
    foreach ($lines as [$p, $n]) {
      q("INSERT INTO sale_items(sale_id,product_id,quantity,unit_price,unit_cost) VALUES(?,?,?,?,?)", [$sid, $p['id'], $n, $p['selling_price'], $p['buying_price']]);
      q("UPDATE products SET stock=stock-? WHERE id=?", [$n, $p['id']]);
    }
    if ($paid < $total) q("INSERT INTO credits(sale_id,customer_id,total_amount,amount_paid,balance,status) VALUES(?,?,?,?,?,?)", [$sid, $cust, $total, $paid, round($total - $paid, 2), $paid > 0 ? 'Partial' : 'Unpaid']);
    $pdo->commit(); flash("Sale #$sid saved. Total ".money($total).($paid < $total ? ', balance '.money($total - $paid).' recorded as credit.' : '.'));
  } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash(fail_msg($ex), 'error'); }
  redirect('sales.php');
}
$products = q("SELECT id,name,selling_price,stock FROM products WHERE stock>0 ORDER BY name")->fetchAll();
$custs = q("SELECT id,name FROM customers ORDER BY name")->fetchAll();
$recent = q("SELECT s.*,c.name cname FROM sales s LEFT JOIN customers c ON c.id=s.customer_id ORDER BY s.id DESC LIMIT 10")->fetchAll();
include 'includes/header.php'; ?>
<div class="two">
<div class="card"><h2>Add products</h2>
<div class="form"><div><label>Product</label><select id="prod"></select></div><div><label>Quantity</label><input type="number" id="qty" min="1" value="1"></div><div><button type="button" id="add">Add to cart</button></div></div>
<div class="tw" style="margin-top:14px"><table><thead><tr><th>Product</th><th class="r">Price</th><th style="width:90px">Qty</th><th class="r">Line total</th><th></th></tr></thead><tbody id="cartBody"></tbody></table></div>
<p id="empty" class="muted">The cart is empty.</p></div>
<form method="post" class="card" id="saleForm"><?= csrf_field() ?><input type="hidden" name="cart" id="cartJson">
<h2>Payment</h2><div class="muted">Total to pay</div><div class="total" id="grand">$0.00</div><br>
<div class="form" style="grid-template-columns:1fr">
<div><label>Payment type</label><select name="payment_type" id="ptype"><option value="cash">Cash (paid in full)</option><option value="credit">Credit (pay later)</option></select></div>
<div><label>Customer <span class="muted" id="custHint">(optional)</span></label><select name="customer_id" id="cust"><option value="">Walk-in customer</option><?php foreach ($custs as $c) echo '<option value="'.$c['id'].'">'.e($c['name']).'</option>'; ?></select></div>
<div id="paidBox" hidden><label>Amount paid now</label><input type="number" step="0.01" min="0" name="amount_paid" id="paid" value="0"></div>
<div id="balBox" class="muted" hidden>Balance on credit: <b id="bal">0.00</b></div>
<button type="submit" id="save">Save sale</button></div></form></div>
<div class="card tw"><h2>Latest sales</h2><table><thead><tr><th>#</th><th>Date</th><th>Customer</th><th>Type</th><th class="r">Total</th><th>Status</th></tr></thead><tbody>
<?php foreach ($recent as $s): ?><tr><td><?= $s['id'] ?></td><td><?= e($s['sale_date']) ?></td><td><?= e($s['cname'] ?: 'Walk-in') ?></td><td><?= e(ucfirst($s['payment_type'])) ?></td><td class="r"><?= money($s['total']) ?></td>
<td><span class="badge <?= $s['payment_status'] === 'Paid' ? 'b-ok' : 'b-warn' ?>"><?= e($s['payment_status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
<script>
const CUR = <?= json_encode(CURRENCY) ?>, P = <?= json_encode($products) ?>; let cart = {};
const $ = id => document.getElementById(id), fmt = n => CUR + (+n).toFixed(2);
P.forEach(p => $('prod').insertAdjacentHTML('beforeend', `<option value="${p.id}">${p.name.replace(/</g,'&lt;')} – ${fmt(p.selling_price)} (${p.stock} in stock)</option>`));
function total() { return Object.entries(cart).reduce((s, [id, n]) => s + n * P.find(p => p.id == id).selling_price, 0); }
function render() {
  const rows = Object.entries(cart).map(([id, n]) => { const p = P.find(x => x.id == id);
    return `<tr><td>${p.name.replace(/</g,'&lt;')}</td><td class="r">${fmt(p.selling_price)}</td><td><input type="number" min="1" max="${p.stock}" value="${n}" onchange="setQty(${id},this.value)"></td><td class="r">${fmt(n * p.selling_price)}</td><td><button type="button" class="btn danger sm" onclick="delItem(${id})">Remove</button></td></tr>`; });
  $('cartBody').innerHTML = rows.join(''); $('empty').hidden = rows.length > 0; $('grand').textContent = fmt(total());
  $('cartJson').value = JSON.stringify(Object.entries(cart).map(([id, qty]) => ({ id: +id, qty }))); upd();
}
function setQty(id, v) { const p = P.find(x => x.id == id); v = Math.max(1, Math.min(+v || 1, p.stock)); cart[id] = v; render(); }
function delItem(id) { delete cart[id]; render(); }
$('add').onclick = () => { const id = $('prod').value; if (!id) return; const p = P.find(x => x.id == id); const n = Math.max(1, +$('qty').value || 1);
  if ((cart[id] || 0) + n > p.stock) { alert('Only ' + p.stock + ' of ' + p.name + ' in stock.'); return; } cart[id] = (cart[id] || 0) + n; $('qty').value = 1; render(); };
function upd() { const cr = $('ptype').value === 'credit'; $('paidBox').hidden = $('balBox').hidden = !cr; $('custHint').textContent = cr ? '(required)' : '(optional)'; $('cust').required = cr;
  $('bal').textContent = fmt(Math.max(0, total() - (+$('paid').value || 0))); }
$('ptype').onchange = upd; $('paid').oninput = upd;
$('saleForm').addEventListener('submit', ev => { if (!Object.keys(cart).length) { ev.preventDefault(); alert('Add at least one product first.'); } });
render();
</script>
<?php include 'includes/footer.php'; ?>
