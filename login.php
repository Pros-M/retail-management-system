<?php
require 'includes/config.php';
if (isset($_SESSION['user'])) redirect('index.php');
$first = q("SELECT COUNT(*) FROM users")->fetchColumn() == 0;
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? '';
  if ($first) {
    $n = trim($_POST['full_name'] ?? '');
    if ($n === '' || $u === '' || strlen($p) < 6) { $err = 'Enter your name, a username and a password of at least 6 characters.'; }
    else { q("INSERT INTO users(full_name,username,password,role) VALUES(?,?,?,'admin')", [$n, $u, password_hash($p, PASSWORD_DEFAULT)]); flash('Administrator created. Please log in.'); redirect('login.php'); }
  } else {
    $row = q("SELECT * FROM users WHERE username=?", [$u])->fetch();
    if ($row && password_verify($p, $row['password'])) {
      session_regenerate_id(true); unset($row['password']); $_SESSION['user'] = $row; redirect('index.php');
    }
    $err = 'Wrong username or password.';
  }
}
$f = flash();
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Log in | <?= e(SHOP_NAME) ?></title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="login"><div class="card"><h2>🛍️ <?= e(SHOP_NAME) ?></h2>
<p class="muted"><?= $first ? 'Welcome! Create the administrator account to get started.' : 'Log in to manage your shop.' ?></p>
<?php if ($err): ?><div class="alert error"><?= e($err) ?></div><?php endif; ?>
<?php if ($f): ?><div class="alert <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif; ?>
<form method="post" class="form" style="grid-template-columns:1fr"><?= csrf_field() ?>
<?php if ($first): ?><div><label>Full name</label><input name="full_name" required></div><?php endif; ?>
<div><label>Username</label><input name="username" required autofocus></div>
<div><label>Password</label><input type="password" name="password" required></div>
<button type="submit"><?= $first ? 'Create administrator' : 'Log in' ?></button></form></div></div></body></html>
