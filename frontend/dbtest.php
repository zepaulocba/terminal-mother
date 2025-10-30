<?php
$mysqli = new mysqli("127.0.0.1","orion","#orQPL5E93","orion_missao");
if ($mysqli->connect_errno) { http_response_code(500); die("ERRO DB: ".$mysqli->connect_error); }
$r = $mysqli->query("SELECT 1 AS ok");
$row = $r->fetch_assoc();
echo "DB OK = ".$row["ok"]."\n";
