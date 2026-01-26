<?php
// /logout.php (AAI) — limpa sessão local + cookies locais + garante logout no SSO central

if (session_status() === PHP_SESSION_NONE) session_start();

// 1) Zera sessão PHP
$_SESSION = [];

// 2) Remove cookie da sessão PHP
if (ini_get('session.use_cookies')) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, $p['path'] ?? '/', $p['domain'] ?? '', (bool)($p['secure'] ?? false), (bool)($p['httponly'] ?? true));
}

// 3) Destroi sessão
session_destroy();

// 4) Remove cookie local antigo (se ainda existir)
// (mantém como você fez)
setcookie('user_session', '', time() - 3600, '/', '.gerenciamentocohidro.com.br', true, true);
setcookie('user_session', '', time() - 3600, '/', 'aai.gerenciamentocohidro.com.br', true, true);

// 5) Remove cookie SSO (coh_sso) — apaga nas 2 variações de domínio
$clearCohSso = function(string $domain) {
  setcookie('coh_sso', '', [
    'expires'  => time() - 3600,
    'path'     => '/',
    'domain'   => $domain,
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'None',
  ]);
};

// tenta via lib (ok), mas ainda assim aplica “na marra” nos 2 domínios
$lib = __DIR__ . '/php/sso_lib.php';
if (is_file($lib)) {
  require_once $lib;
  if (function_exists('sso_clear_cookie')) {
    sso_clear_cookie(); // se ela já apaga .gerenciamentocohidro.com.br, ótimo
  }
}

// garante remoção em ambos
$clearCohSso('.gerenciamentocohidro.com.br');
$clearCohSso('gerenciamentocohidro.com.br');

// 6) Volta para o LOGOUT da Central (mais garantido)
header('Location: https://gerenciamentocohidro.com.br/logout.php');
exit;
