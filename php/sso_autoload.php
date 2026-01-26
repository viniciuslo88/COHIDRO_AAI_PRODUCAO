<?php
// AAI auto_prepend_file

// bypass para debug (não roda SSO)
if (isset($_GET['no_sso']) && $_GET['no_sso'] === '1') {
  return;
}

$current = basename($_SERVER['PHP_SELF'] ?? '');

// Não injeta SSO nas páginas de login/cadastro/reset locais
if (in_array($current, [
  'login_cpf.php',
  'login_senha.php',
  'login.php',
  'primeiro_acesso.php',
  'solicitar_reset.php',
], true)) {
  return;
}

$bootstrap = __DIR__ . '/sso_bootstrap.php';
if (is_file($bootstrap)) {
  require_once $bootstrap;
}
