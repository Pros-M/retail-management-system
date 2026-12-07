<?php
// ---- Edit these to match your MySQL Workbench connection ----
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'rms_db';
const DB_USER = 'root';
const DB_PASS = 'root123';
const SHOP_NAME = 'LUVHE RETAIL SHOP';
const CURRENCY = '$';

session_start();
try {
  $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (PDOException $ex) {
  die('<h3>Database connection failed</h3><p>Run database/rms_db.sql in MySQL Workbench, then check includes/config.php.</p><pre>'.htmlspecialchars($ex->getMessage()).'</pre>');
}
function q($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v) { return CURRENCY.number_format((float)$v, 2); }
function flash($m = null, $t = 'success') {
  if ($m !== null) { $_SESSION['flash'] = [$m, $t]; return; }
  if (isset($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
  return null;
}
function redirect($u) { header("Location: $u"); exit; }
function require_login() { if (!isset($_SESSION['user'])) redirect('login.php'); }
function require_admin() { require_login(); if ($_SESSION['user']['role'] !== 'admin') { flash('That page is for administrators only.', 'error'); redirect('index.php'); } }
function csrf_field() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
function fail_msg($ex) { return $ex instanceof PDOException ? 'Could not save: the record is in use or the data is invalid.' : $ex->getMessage(); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
  die('Your session expired. Go back, refresh the page and try again.');
}
