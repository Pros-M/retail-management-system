<?php
require_once __DIR__.'/config.php'; require_login();
$cur = basename($_SERVER['PHP_SELF']); $isAdmin = $_SESSION['user']['role'] === 'admin';
$menu = [['index.php','Dashboard','🏠',0],['sales.php','New sale','🛒',0],['credits.php','Credits','💳',0],['customers.php','Customers','👥',0],['returns.php','Returns','↩️',0],
  ['products.php','Products','📦',1],['purchases.php','Purchases','🚚',1],['suppliers.php','Suppliers','🏭',1],['expenses.php','Expenses','🧾',1],['reports.php','Reports','📊',1],['users.php','Users','🔐',1]];
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'RMS') ?> | <?= e(SHOP_NAME) ?></title><link rel="stylesheet" href="assets/style.css"></head><body>
<aside class="side"><div class="brand">🛍️ <?= e(SHOP_NAME) ?></div><nav>
<?php foreach ($menu as $m) { if ($m[3] && !$isAdmin) continue; echo '<a href="'.$m[0].'" class="'.($cur === $m[0] ? 'on' : '').'"><span>'.$m[2].'</span>'.$m[1].'</a>'; } ?>
</nav><div class="who"><b><?= e($_SESSION['user']['full_name']) ?></b><small><?= e(ucfirst($_SESSION['user']['role'])) ?></small><a href="logout.php">Log out</a></div></aside>
<main><h1><?= e($title ?? '') ?></h1>
<?php if ($f = flash()): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
