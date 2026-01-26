<?php
require_once __DIR__ . '/sso_guard.php';
header('Content-Type: text/plain; charset=UTF-8');

echo "HOST: " . ($_SERVER['HTTP_HOST'] ?? '') . "\n";
echo "HTTPS: " . (!empty($_SERVER['HTTPS']) ? $_SERVER['HTTPS'] : 'OFF') . "\n";
echo "XFP: " . ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '-') . "\n";

echo "COOKIE_PRESENT: " . (isset($_COOKIE[SSO_COOKIE_NAME]) ? "YES" : "NO") . "\n";
echo "COOKIE_LEN: " . strlen((string)($_COOKIE[SSO_COOKIE_NAME] ?? '')) . "\n";

$u = sso_current_user();
echo "JWT_VERIFY: " . ($u ? "OK" : "FAIL") . "\n";
if ($u) {
  echo "CPF: " . ($u['cpf'] ?? '') . "\n";
  echo "SYSTEMS: " . json_encode($u['systems'] ?? []) . "\n";
}
