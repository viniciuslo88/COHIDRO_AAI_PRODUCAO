<?php
// aai/php/aai_acl.php — bloqueio de rotas por nível

function aai_current_level(): int {
  // tente pegar dos nomes mais comuns que você usa
  if (isset($_SESSION['access_level'])) return (int)$_SESSION['access_level'];
  if (isset($_SESSION['nivel'])) return (int)$_SESSION['nivel'];
  return 0;
}

function aai_enforce_acl(): void {
  if (session_status() === PHP_SESSION_NONE) session_start();

  $lvl  = aai_current_level();
  $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

  // Se não está logado, não faz nada aqui (seu guard de login cuida)
  if (empty($_SESSION['cpf']) && empty($_SESSION['id_colaborador']) && empty($_SESSION['user_id'])) return;

  // ===== REGRAS PARA NÍVEL 1 =====
  if ($lvl === 1) {
    // bloqueia áreas “admin/gestão” (ajuste os prefixos conforme seus caminhos reais)
    $blockedPrefixes = [
      '/admin',
      '/app/admin',
      '/app/gestao',
      '/app/financeiro',
      '/app/diretoria',
      '/dashboard_admin',
      '/dashboard.php', // se essa for a dashboard “alta”
    ];

    foreach ($blockedPrefixes as $pre) {
      if ($pre !== '/' && str_starts_with($path, $pre)) {
        // manda para a área permitida do nível 1
        header('Location: /app/colaborador/dashboard.php?err=sem_acesso');
        exit;
      }
    }
  }

  // aqui você pode adicionar regras para outros níveis se quiser
}
