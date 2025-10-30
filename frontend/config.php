<?php
// PDO
$dsn = 'mysql:host=127.0.0.1;dbname=orion_missao;charset=utf8mb4';
$pdo = new PDO($dsn, 'orion', '#orQPL5E93', [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Sessão segura
if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => false,   // true se for HTTPS
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}
