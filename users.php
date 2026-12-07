<?php
require 'includes/config.php'; require_admin(); $title = 'Users'; $me = $_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $a = $_POST['action'] ?? '';
    if ($a === 'delete') {
      if ($_POST['id'] == $me) throw new Exception('You cannot delete your own account.');
      q("DELETE FROM users WHERE id=?", [$_POST['id']]); flash('User deleted.');
    } elseif ($a === 'reset') {
      if (strlen($_POST['password']) < 6) throw new Exception('Password must be at least 6 characters.');
      q("UPDATE users SET password=? WHERE id=?", [password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['id']]); flash('Password updated.');
    } else {
      $n = trim($_POST['full_name']); $u = trim($_POST['username']); $role = $_POST['role'] === 'admin' ? 'admin' : 'cashier';
      if ($n === '' || $u === '' || strlen($_POST['password']) < 6) throw new Exception('Fill in all fields. The password needs at least 6 characters.');
      q("INSERT INTO users(full_name,username,password,role) VALUES(?,?,?,?)", [$n, $u, password_hash($_POST['password'], PASSWORD_DEFAULT), $role]); flash('User added.');
    }
  } catch (Exception $ex) { flash($ex instanceof PDOException ? 'That username already exists, or the user has recorded transactions.' : $ex->getMessage(), 'error'); }
  redirect('users.php');
}
$rows = q("SELECT * FROM users ORDER BY full_name")->fetchAll();
include 'includes/header.php'; ?>
<div class="card"><h2>Add a user</h2><form method="post" class="form"><?= csrf_field() ?>
<div><label>Full name</label><input name="full_name" required></div><div><label>Username</label><input name="username" required></div>
<div><label>Password</label><input type="password" name="password" required minlength="6"></div>
<div><label>Role</label><select name="role"><option value="cashier">Cashier (sales, credits, customers, returns)</option><option value="admin">Administrator (everything)</option></select></div>
<div><button type="submit">Add user</button></div></form></div>
<div class="card tw"><table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>New password</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $u): ?><tr><td><?= e($u['full_name']) ?></td><td><?= e($u['username']) ?></td><td><span class="badge <?= $u['role'] === 'admin' ? 'b-warn' : 'b-ok' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
<td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="password" name="password" minlength="6" placeholder="Min 6 characters" style="max-width:190px"><button class="sm" type="submit">Reset</button></form></td>
<td class="r"><?php if ($u['id'] != $me): ?><form method="post" data-confirm="Delete this user?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn danger sm" type="submit">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>
