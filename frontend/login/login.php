<?php
require __DIR__.'/../config.php';
$login = trim($_POST['login'] ?? '');
$pass  = $_POST['password'] ?? '';

if ($login==='' || $pass==='') { header('Location: /terminal-mother/login/?err=empty'); exit; }

if (preg_match('/^\d{4}$/',$login)) {
  $st=$pdo->prepare('SELECT * FROM users WHERE matricula=? LIMIT 1'); $st->execute([$login]);
} else {
  $st=$pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1'); $st->execute([$login]);
}
$u=$st->fetch();
if (!$u || !password_verify($pass,$u['password_hash'])) { header('Location: /terminal-mother/login/?err=auth'); exit; }

if ((int)$u['is_active'] !== 1) { header('Location: /terminal-mother/login/?err=inactive'); exit; }

$pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$u['id']]);
session_regenerate_id(true);
$_SESSION['uid']=$u['id']; $_SESSION['matricula']=$u['matricula']; $_SESSION['name']=$u['name'];
header('Location: /terminal-mother/dashboard/');
