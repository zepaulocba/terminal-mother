<?php
require __DIR__.'/../config.php';

$ident = trim($_POST['ident'] ?? '');
$pass  = (string)($_POST['password'] ?? '');

if ($ident === '' || $pass === '') {
  header('Location: /terminal-mother/login/?err=auth'); exit;
}

// Decide se é matrícula (4 dígitos) ou e-mail
$isMat = (bool)preg_match('/^\d{4}$/', $ident);

if ($isMat) {
  $st = $pdo->prepare('SELECT * FROM users WHERE matricula=? LIMIT 1');
  $st->execute([$ident]);
} else {
  $st = $pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
  $st->execute([$ident]);
}

$user = $st->fetch();

if (!$user || (int)$user['is_active'] !== 1) {
  header('Location: /terminal-mother/login/?err=auth'); exit;
}

if (!password_verify($pass, $user['password_hash'])) {
  header('Location: /terminal-mother/login/?err=auth'); exit;
}

// Login OK — cria sessão
$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['name']      = $user['name'];
$_SESSION['matricula'] = $user['matricula'];
$_SESSION['avatar_path']= $user['avatar_path'] ?? null;

$pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$user['id']]);

session_regenerate_id(true);
header('Location: /terminal-mother/dashboard/?s=1'); // sucesso
