<?php

session_start();

$cpf = $_SESSION['cpf'] ?? null;
// require_once __DIR__ . "/php/auth_check.php";
echo "o cpf é: " . $cpf;

?>


