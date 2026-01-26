<?php
// AAI: cria sessão local a partir do cookie SSO
require_once __DIR__ . '/conn.php';       // pode criar $conn (mysqli) ou $pdo (PDO)
require_once __DIR__ . '/sso_guard.php';

if (session_status() === PHP_SESSION_NONE) session_start();

/**
 * Destino padrão após login SSO
 * - Nível 1 -> form_atividades.php
 * - Outros -> /
 */
function aai_post_login_dest(): string {
  $lvl = (int)($_SESSION['access_level'] ?? ($_SESSION['nivel'] ?? 0));
  return ($lvl === 1) ? '/form_atividades.php' : '/';
}

/**
 * Se estiver em páginas de login/reset e já estiver autenticado,
 * NÃO mostra login de novo — redireciona.
 */
function aai_redirect_if_on_login_pages(): void {
  $current = basename($_SERVER['PHP_SELF'] ?? '');
  $loginPages = [
    'login.php',
    'login_cpf.php',
    'login_senha.php',
    'primeiro_acesso.php',
    'solicitar_reset.php',
  ];

  // Se já tem sessão local, sai das páginas de login
  if (in_array($current, $loginPages, true)) {
    if (!empty($_SESSION['cpf']) || !empty($_SESSION['user_id']) || !empty($_SESSION['id_colaborador'])) {
      header('Location: ' . aai_post_login_dest());
      exit;
    }
  }
}

/**
 * ACL básico (nível 1)
 * - Nível 1 NÃO acessa index/dashboard/admin
 * - Sempre redireciona para /form_atividades.php quando tentar algo fora do permitido
 */
function aai_acl_enforce_level1(): void {
  $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
  $lvl  = (int)($_SESSION['access_level'] ?? ($_SESSION['nivel'] ?? 0));

  if ($lvl !== 1) return;

  // páginas permitidas (exatas) para o nível 1
  $allowedExact = [
    '/form_atividades.php',
    '/logout.php',
  ];

  // pastas permitidas (estáticos / endpoints)
  $allowedPrefixes = [
    '/assets', '/css', '/js', '/img', '/images', '/uploads',
    '/php',
  ];

  $ok = in_array($path, $allowedExact, true);
  if (!$ok) {
    foreach ($allowedPrefixes as $pre) {
      if (function_exists('str_starts_with')) {
        if (str_starts_with($path, $pre)) { $ok = true; break; }
      } else {
        if (substr($path, 0, strlen($pre)) === $pre) { $ok = true; break; }
      }
    }
  }

  if (!$ok) {
    header('Location: /form_atividades.php');
    exit;
  }
}

/* ============ 1) Se já tem sessão, só aplica regras e sai ============ */
if (!empty($_SESSION['id_colaborador']) || !empty($_SESSION['user_id']) || !empty($_SESSION['cpf'])) {
  aai_redirect_if_on_login_pages();
  aai_acl_enforce_level1();
  return;
}

/* ============ 2) Se NÃO tem sessão, tenta criar via cookie SSO ============ */
$u = sso_require_login('aai'); // aqui ele já valida cookie e systems[]

// normaliza cpf do token
$cpf = preg_replace('/\D+/', '', (string)($u['cpf'] ?? ''));
$cpf = str_pad(substr($cpf, 0, 11), 11, '0', STR_PAD_LEFT);

// --- busca colaborador (PDO ou mysqli) ---
$row = null;

try {
  if (isset($pdo) && $pdo instanceof PDO) {
    $st = $pdo->prepare("
      SELECT id_colaborador, nome, diretoria, funcao, status, celular, cpf, email, access_level
      FROM colaboradores
      WHERE LPAD(REPLACE(REPLACE(REPLACE(IFNULL(cpf,''),'.',''),'-',''),' ',''), 11, '0') = LPAD(?, 11, '0')
      LIMIT 1
    ");
    $st->execute([$cpf]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;

  } elseif (isset($conn) && $conn instanceof mysqli) {
    $sql = "SELECT id_colaborador, nome, diretoria, funcao, status, celular, cpf, email, access_level
            FROM colaboradores
            WHERE LPAD(REPLACE(REPLACE(REPLACE(IFNULL(cpf,''),'.',''),'-',''),' ',''), 11, '0') = LPAD(?, 11, '0')
            LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param('s', $cpf);
    $st->execute();
    $res = $st->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $st->close();
  }
} catch (Throwable $e) {
  $row = null;
}

// Se não achou, manda pra central com erro
if (!$row) {
  header('Location: https://gerenciamentocohidro.com.br/?err=usuario_aai_nao_encontrado');
  exit;
}

session_regenerate_id(true);

// grava sessão local
$_SESSION['id_colaborador'] = (int)$row['id_colaborador'];
$_SESSION['user_id']        = (int)$row['id_colaborador'];
$_SESSION['cpf']            = str_pad(preg_replace('/\D+/', '', (string)$row['cpf']), 11, '0', STR_PAD_LEFT);
$_SESSION['nome']           = (string)($row['nome'] ?? '');
$_SESSION['email']          = (string)($row['email'] ?? '');
$_SESSION['diretoria']      = (string)($row['diretoria'] ?? '');
$_SESSION['funcao']         = (string)($row['funcao'] ?? '');
$_SESSION['access_level']   = (int)($row['access_level'] ?? 0);
$_SESSION['nivel']          = (int)($row['access_level'] ?? 0);

// flags comuns
$_SESSION['is_auth']        = true;
$_SESSION['is_logged']      = true;
$_SESSION['logged_in']      = true;
$_SESSION['auth']           = 1;

/* ============ 3) Depois de criar sessão: sai das telas de login e aplica ACL ============ */
aai_redirect_if_on_login_pages();
aai_acl_enforce_level1();
