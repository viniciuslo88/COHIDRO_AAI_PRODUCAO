<?php
require_once __DIR__ . '/sso_config.php';
require_once __DIR__ . '/sso_lib.php';

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: text/plain; charset=UTF-8');

$cookieName = defined('SSO_COOKIE_NAME') ? SSO_COOKIE_NAME : 'coh_sso';
$jwt = (string)($_COOKIE[$cookieName] ?? '');

echo "AAI HOST: " . ($_SERVER['HTTP_HOST'] ?? '') . "\n";
echo "COOKIE_NAME: {$cookieName}\n";
echo "COOKIE_PRESENT: " . ($jwt !== '' ? 'YES' : 'NO') . "\n";
echo "COOKIE_LEN: " . strlen($jwt) . "\n";

if ($jwt !== '') {
  $p = sso_jwt_verify($jwt);
  echo "JWT_VERIFY: " . ($p ? 'OK' : 'FAIL') . "\n";
  if ($p) {
    echo "ISS: " . ($p['iss'] ?? '') . "\n";
    echo "CPF: " . ($p['cpf'] ?? '') . "\n";
    echo "SYSTEMS: " . json_encode($p['systems'] ?? []) . "\n";
    echo "EXP: " . ($p['exp'] ?? '') . "\n";
    echo "NOW: " . time() . "\n";
  }
}

echo "\nSESSION cpf: " . ($_SESSION['cpf'] ?? '') . "\n";
echo "SESSION nivel: " . ($_SESSION['nivel'] ?? '') . "\n";
