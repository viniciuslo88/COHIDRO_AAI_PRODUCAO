<?php
// /php/sso_guard.php (AAI)
// - redireciona para login_cpf.php (SSO central)
// - anti-loop (tenta 1 vez)
// - limpa cookie inválido/expirado para evitar loop infinito

require_once __DIR__ . '/sso_lib.php';
require_once __DIR__ . '/sso_config.php';

function sso_cookie_name(): string {
  return defined('SSO_COOKIE_NAME') ? SSO_COOKIE_NAME : 'coh_sso';
}

function sso_clear_cookie_local(): void {
  $name = sso_cookie_name();
  setcookie($name, '', [
    'expires'  => time() - 3600,
    'path'     => '/',
    'domain'   => (defined('SSO_COOKIE_DOMAIN') ? SSO_COOKIE_DOMAIN : '.gerenciamentocohidro.com.br'),
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'None',
  ]);
}

function sso_current_user(): ?array {
  $token = (string)($_COOKIE[sso_cookie_name()] ?? '');
  if ($token === '') return null;
  return sso_jwt_verify($token);
}

/**
 * Monta URL absoluta atual com ?sso_try=1 (para anti-loop)
 */
function sso_current_url_with_try(int $try): string {
  $scheme = sso_is_https() ? 'https://' : 'http://';
  $host = (string)($_SERVER['HTTP_HOST'] ?? '');
  $uri  = (string)($_SERVER['REQUEST_URI'] ?? '/');

  // injeta/atualiza sso_try
  $parts = parse_url($uri);
  $path  = $parts['path'] ?? '/';
  $qs    = [];
  if (!empty($parts['query'])) parse_str($parts['query'], $qs);
  $qs['sso_try'] = $try;
  $query = http_build_query($qs);

  return $scheme . $host . $path . ($query ? ('?' . $query) : '');
}

function sso_require_login(?string $requiredSystem = null): array {
  $u = sso_current_user();

  if (!$u) {
    // cookie inexistente OU inválido
    // se cookie existe mas inválido, limpa pra não loopar
    $raw = (string)($_COOKIE[sso_cookie_name()] ?? '');
    if ($raw !== '') {
      sso_clear_cookie_local();
    }

    $try = (int)($_GET['sso_try'] ?? 0);

    // tenta 1 vez ir ao SSO central, depois cai pro login local do AAI (se você quiser)
    if ($try >= 1) {
      header('Location: /login_cpf.php?err=sso_fail');
      exit;
    }

    $next = sso_current_url_with_try(1);

    header('Location: https://gerenciamentocohidro.com.br/login_cpf.php?next=' . urlencode($next));
    exit;
  }

  if ($requiredSystem) {
    $systems = $u['systems'] ?? [];
    if (!is_array($systems) || !in_array($requiredSystem, $systems, true)) {
      header('Location: https://gerenciamentocohidro.com.br/?err=sem_acesso');
      exit;
    }
  }

  return $u;
}
