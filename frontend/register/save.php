<?php
require __DIR__.'/../config.php';

function matricula_rand(PDO $pdo): string {
  for ($i=0; $i<20; $i++) {
    $n = str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    if ($n === '0101') continue; // reservado
    $st = $pdo->prepare('SELECT 1 FROM users WHERE matricula=?'); $st->execute([$n]);
    if (!$st->fetch()) return $n;
  }
  throw new RuntimeException('Falha ao gerar matrícula');
}

// Campos
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = preg_replace('/\D+/', '', $_POST['phone'] ?? '') ?: null;  // só dígitos
$cpf     = preg_replace('/\D+/', '', $_POST['cpf']   ?? '') ?: null;
$cep     = preg_replace('/\D+/', '', $_POST['cep']   ?? '') ?: null;
$address = trim($_POST['address'] ?? '');
$city    = trim($_POST['city'] ?? '');
$state   = strtoupper(trim($_POST['state'] ?? ''));
$pass    = $_POST['password'] ?? '';

// Obrigatórios
if ($name==='' || $email==='' || $pass===''){
  http_response_code(400); exit('Campos obrigatórios faltando');
}

// Upload avatar (opcional)
$avatarPath = null;
if (!empty($_FILES['avatar']['tmp_name'])) {
  $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
  $ext = $ext ? ('.'.preg_replace('/[^a-zA-Z0-9]/','', $ext)) : '';
  $fname = bin2hex(random_bytes(8)).$ext;
  $dest = __DIR__.'/../avatars/'.$fname;
  if (!@move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
    http_response_code(500); exit('Falha upload avatar');
  }
  $avatarPath = '/terminal-mother/avatars/'.$fname;
}

$matricula = matricula_rand($pdo);
$hash = password_hash($pass, PASSWORD_ARGON2ID);

try{
  $st = $pdo->prepare('INSERT INTO users
    (matricula,name,email,phone,cpf,cep,address,city,state,avatar_path,password_hash,is_active)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,0)');
  $st->execute([$matricula,$name,$email,$phone,$cpf,$cep,$address,$city,$state,$avatarPath,$hash]);
}catch(PDOException $e){
  if ($avatarPath) @unlink(__DIR__.'/../'.ltrim($avatarPath,'/terminal-mother/'));
  if (str_contains($e->getMessage(),'uq_users_email')) { http_response_code(409); exit('E-mail já cadastrado'); }
  if (str_contains($e->getMessage(),'uq_users_cpf'))   { http_response_code(409); exit('CPF já cadastrado'); }
  http_response_code(500); exit('Erro ao salvar');
}

header('Location: /terminal-mother/register/?ok=1');
