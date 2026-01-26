<?php
session_start();
require_once __DIR__ . "/php/conn.php";

/* ==============================
   Helpers CPF
============================== */
function onlyDigits($s){ return preg_replace('/\D/', '', $s ?? ''); }
function formatCPF($cpf) {
    $cpf = onlyDigits($cpf);
    if (strlen($cpf) === 11) {
        return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpf);
    }
    return $cpf;
}

// CPF de entrada (GET ou sessão)
$cpf_input = $_GET['cpf'] ?? ($_SESSION['cpf'] ?? '');
if (empty($cpf_input)) { die("CPF não informado!"); }
$cpf_raw = onlyDigits($cpf_input);
$cpf_fmt = formatCPF($cpf_raw);

/* ==============================
   Carrega colaborador (inclui data_inicio)
============================== */
$stmt = $conn->prepare("SELECT nome, cpf, diretoria, data_inicio FROM colaboradores WHERE cpf = ?");
$stmt->bind_param("s", $cpf_raw);
$stmt->execute();
$res = $stmt->get_result();
if (!$res->num_rows) { die("Colaborador não encontrado."); }
$row = $res->fetch_assoc();
$nome       = $row['nome'];
$diretoria  = $row['diretoria'];
$data_inicio_colab = $row['data_inicio'] ?? null;
$stmt->close();

if ($data_inicio_colab) {
  $data_inicio_dt  = new DateTime($data_inicio_colab);
  $data_inicio_ymd = $data_inicio_dt->format('Y-m-d');
} else {
  $data_inicio_dt  = null;
  $data_inicio_ymd = null;
}

/* =========================================================
   LGPD — termo externo + verificação de aceite
========================================================= */
$TERMO_PATH = __DIR__ . '/assets/lgpd/termo.html';

// Carrega arquivo do termo
$termo_tpl = '';
if (is_readable($TERMO_PATH)) {
  $termo_tpl = file_get_contents($TERMO_PATH);
} else {
  $termo_tpl = '<h2>Termo LGPD</h2><p>Conteúdo do termo não encontrado. Contate o administrador.</p>';
}

// Calcula hash de versão a partir do template bruto (sem placeholders)
$version_hash = sha1(preg_replace('/\s+/', '', strip_tags($termo_tpl)));

// Substitui placeholders para exibir ao usuário
$termo_renderizado = str_replace(
  ['[[NOME]]','[[CPF]]'],
  [htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'), htmlspecialchars($cpf_fmt, ENT_QUOTES, 'UTF-8')],
  $termo_tpl
);

// Verifica se já existe aceite para este CPF e esta versão
$chk = $conn->prepare("SELECT 1 FROM lgpd_aceites_aai WHERE cpf = ? AND version_hash = ? LIMIT 1");
$chk->bind_param("ss", $cpf_raw, $version_hash);
$chk->execute();
$chk->store_result();
$ja_aceitou = (bool)$chk->num_rows;
$chk->close();

$SHOW_LGPD_MODAL = !$ja_aceitou;

/* =========================================================
   Utilitários de semana (sáb→sex)
========================================================= */
date_default_timezone_set('America/Sao_Paulo');

if (!function_exists('getWeekRange')) {
  function getWeekRange($offset = 0) {
    $hoje = new DateTime();
    $diaSemana = (int)$hoje->format('w'); // 0=dom ... 6=sáb
    $sabado = clone $hoje;
    if ($diaSemana !== 6) { $sabado->modify('last saturday'); }
    if ($offset !== 0) { $sabado->modify("$offset week"); }
    $sexta = clone $sabado; $sexta->modify('+6 days');
    return [
      'inicio'    => $sabado->format('Y-m-d'),
      'fim'       => $sexta->format('Y-m-d'),
      'inicio_br' => $sabado->format('d/m'),
      'fim_br'    => $sexta->format('d/m'),
      'sabado_dt' => $sabado,
    ];
  }
}

if (!function_exists('nomeMesPt')) {
  function nomeMesPt($m) {
    $meses = [1=>'janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
    return $meses[(int)$m];
  }
}

if (!function_exists('firstSaturdayOfMonth')) {
  function firstSaturdayOfMonth(int $year, int $month): DateTime {
    $firstDay = new DateTime(sprintf('%04d-%02d-01', $year, $month));
    $firstSat = clone $firstDay;
    $firstSat->modify('first saturday');
    return $firstSat;
  }
}

/**
 * Semana N = N-ésimo sábado do próprio mês.
 */
if (!function_exists('rotuloSemanaMes')) {
  function rotuloSemanaMes(DateTime $sabado) {
    $ano = (int)$sabado->format('Y');
    $mes = (int)$sabado->format('n');
    $dia = (int)$sabado->format('j'); // 1..31

    // Semana 1 = dias 1–7, Semana 2 = 8–14, etc.
    $semanaN = 1 + intdiv($dia - 1, 7);

    $mesNome = nomeMesPt($mes);
    return "Semana {$semanaN} de " . ucfirst($mesNome) . " / {$ano}";
  }
}

// Cards (semana atual e duas anteriores)
$w0 = getWeekRange(0);
$w1 = getWeekRange(-1);
$w2 = getWeekRange(-2);
$semanas = [
  ['id'=>'sem0','rotulo'=>rotuloSemanaMes($w0['sabado_dt']),'range'=>$w0,'atual'=>true],
  ['id'=>'sem1','rotulo'=>rotuloSemanaMes($w1['sabado_dt']),'range'=>$w1,'atual'=>false],
  ['id'=>'sem2','rotulo'=>rotuloSemanaMes($w2['sabado_dt']),'range'=>$w2,'atual'=>false],
];

/* ==============================
   Semanas já enviadas
   - $enviadas_map: para checar intervalo exato
   - $intervalos_enviados: para checar qualquer sobreposição
============================== */
$enviadas_map        = [];
$intervalos_enviados = [];

$q = $conn->prepare("SELECT data_inicial, data_final FROM acompanhamento_atividades WHERE cpf = ?");
$q->bind_param("s", $cpf_raw);
$q->execute();
$r = $q->get_result();
while ($env = $r->fetch_assoc()) {
  $di = $env['data_inicial'] ?? '';
  $df = $env['data_final'] ?? '';
  if ($di && $df) {
    $key = $di . '|' . $df;
    $enviadas_map[$key] = true;
    $intervalos_enviados[] = [
      'ini' => $di,
      'fim' => $df,
    ];
  }
}
$q->close();

/**
 * Verifica se um intervalo [ini, fim] está coberto por
 * ALGUM envio existente — agora considerando SOBREPOSIÇÃO.
 *
 * Regra: se [e_ini, e_fim] intersecta [ini, fim], consideramos coberto.
 * Isso resolve casos em que o colaborador enviou um período que não
 * bate 100% com o nosso cálculo de semana, mas já está atendido.
 */
if (!function_exists('intervalo_coberto')) {
  function intervalo_coberto(string $ini, string $fim, array $intervalos): bool {
    foreach ($intervalos as $iv) {
      $e_ini = $iv['ini'] ?? '';
      $e_fim = $iv['fim'] ?? '';
      if ($e_ini === '' || $e_fim === '') continue;

      // Qualquer sobreposição entre [e_ini, e_fim] e [ini, fim]
      if ($e_ini <= $fim && $e_fim >= $ini) {
        return true;
      }
    }
    return false;
  }
}

/* ==============================
   Anotar nos 3 cards quais semanas já foram enviadas
============================== */
if (!empty($semanas)) {
  foreach ($semanas as &$s) {
    $ini = $s['range']['inicio'] ?? '';
    $fim = $s['range']['fim']    ?? '';
    $key = $ini . '|' . $fim;

    // Enviado se:
    // - existe um registro exatamente com [ini, fim], OU
    // - existe qualquer envio que sobreponha esse intervalo
    $s['enviada'] = isset($enviadas_map[$key]) || intervalo_coberto($ini, $fim, $intervalos_enviados);
  }
  unset($s);
}

/* ==============================
   Pendentes a partir da data_inicio (sem voltar antes do dia exato)
============================== */
$pendentes = [];

if ($data_inicio_dt) {
  // sábado da semana atual
  $w0_tmp    = getWeekRange(0);
  $sab_atual = $w0_tmp['sabado_dt']; // DateTime

  // sábado da semana que contém a data de início
  $sab_inicio = (function(DateTime $d){
    $w = (int)$d->format('w');
    if ($w === 6) return clone $d;     // já é sábado
    $x = clone $d; $x->modify('last saturday'); return $x;
  })($data_inicio_dt);

  // 1ª janela parcial: começa NO DIA DE INÍCIO e termina na sexta dessa semana
  $ini_1 = $data_inicio_dt->format('Y-m-d');
  $fim_1 = (clone $sab_inicio)->modify('+6 days')->format('Y-m-d');

  if (!intervalo_coberto($ini_1, $fim_1, $intervalos_enviados)) {
    $pendentes[] = [
      'inicio'    => $ini_1,
      'fim'       => $fim_1,
      'inicio_br' => (new DateTime($ini_1))->format('d/m'),
      'fim_br'    => (new DateTime($fim_1))->format('d/m'),
      'rotulo'    => rotuloSemanaMes($sab_inicio),
      'id_html'   => 'sem_p_' . (new DateTime($ini_1))->format('Ymd')
    ];
  }

  // Demais janelas: semanas COMPLETAS após a primeira (sáb→sex)
  for ($cursor = (clone $sab_inicio)->modify('+7 days'); $cursor <= $sab_atual; $cursor->modify('+7 days')) {
    $ini = $cursor->format('Y-m-d');
    $fim = (clone $cursor)->modify('+6 days')->format('Y-m-d');

    if (!intervalo_coberto($ini, $fim, $intervalos_enviados)) {
      $pendentes[] = [
        'inicio'    => $ini,
        'fim'       => $fim,
        'inicio_br' => (new DateTime($ini))->format('d/m'),
        'fim_br'    => (new DateTime($fim))->format('d/m'),
        'rotulo'    => rotuloSemanaMes($cursor),
        'id_html'   => 'sem_p_' . $cursor->format('Ymd')
      ];
    }
  }
} else {
  // Fallback (sem data de início): últimas 12 semanas
  $MAX_WEEKS_FALLBACK = 12;
  for ($i = $MAX_WEEKS_FALLBACK - 1; $i >= 0; $i--) {
    $wk  = getWeekRange(-$i);
    $ini = $wk['inicio'];
    $fim = $wk['fim'];

    if (!intervalo_coberto($ini, $fim, $intervalos_enviados)) {
      $pendentes[] = [
        'inicio'    => $ini,
        'fim'       => $fim,
        'inicio_br' => $wk['inicio_br'],
        'fim_br'    => $wk['fim_br'],
        'rotulo'    => rotuloSemanaMes($wk['sabado_dt']),
        'id_html'   => "sem_p_fallback_{$i}"
      ];
    }
  }
}

/* ===============================================
   Em qualquer situação (tenha pendências ou não),
   o colaborador só pode preencher a SEMANA ATUAL
   a partir da quinta-feira dessa semana.
=============================================== */
$bloquear_semana_atual_ate_quinta = false;
$data_quinta_atual_br = null;

$hoje = new DateTime('today');

// $w0 é o array retornado por getWeekRange(0):
// ['inicio','fim','inicio_br','fim_br','sabado_dt',...]
$inicio_semana_atual = $w0['inicio']; // Y-m-d
$fim_semana_atual    = $w0['fim'];    // Y-m-d

// Quinta-feira da semana atual: sábado + 5 dias
$quinta_atual_dt = (clone $w0['sabado_dt'])->modify('+5 days');
$data_quinta_atual_br = $quinta_atual_dt->format('d/m/Y');

// Sempre bloqueia a semana atual até chegar quinta
if ($hoje < $quinta_atual_dt) {
  $bloquear_semana_atual_ate_quinta = true;
}

// String de comparação para a semana atual (usado abaixo no select de pendentes)
$range_semana_atual_str = $inicio_semana_atual . '|' . $fim_semana_atual;

/* ==============================
   Meus Relatórios (pré-carregado)
============================== */
$meus_relatorios = [];
$ultimo_id = null;
$pode_editar_ultimo = false;

$stmt = $conn->prepare("
  SELECT id, data_inicial, data_final, data_registro
  FROM acompanhamento_atividades
  WHERE cpf = ?
  ORDER BY data_registro DESC, id DESC
");
$stmt->bind_param("s", $cpf_raw);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
  $row['data_registro'] = $row['data_registro'] ?? null;
  $meus_relatorios[] = $row;
}
$stmt->close();

if (!empty($meus_relatorios)) {
  $ultimo_id = (int)$meus_relatorios[0]['id'];
  $dt_reg = $meus_relatorios[0]['data_registro'] ? new DateTime($meus_relatorios[0]['data_registro']) : null;
  if ($dt_reg) {
    $diff = (new DateTime('now'))->getTimestamp() - $dt_reg->getTimestamp();
    $pode_editar_ultimo = ($diff <= 24*60*60); // 24h
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Acompanhamento de Atividades</title>
  <script src="https://cdn.tailwindcss.com"></script>
   
    <style>
      body{font-family:'Inter',sans-serif;}
    
      /* MODAIS (ver/editar) — acima do TOPBAR (z-[80]) */
      .modal{
        display:none;
        position:fixed;
        inset:0;
        background:rgba(0,0,0,.45);
        z-index:120; /* > 80 */
      }
      .modal.show{display:block;}
    
      /* (Opcional) abre abaixo do topbar, sem “cortar” */
      .modal .mx-auto{
        padding-top: 96px; /* ajuste fino: 80~120 */
      }
    
      /* Slide-over (Meus Relatórios) — também acima do TOPBAR */
      .sheet{position:fixed;inset:0;z-index:110;display:none;}
      .sheet.show{display:block;}
    
      /* Backdrop do sheet (fica abaixo do painel) */
      .sheet-backdrop{
        position:absolute;
        inset:0;
        background:rgba(0,0,0,.40);
        z-index:0;
      }
    
      /* Painel acima do backdrop */
      .sheet-panel{
        position:absolute;
        top:0;
        left:0;
        height:100%;
        width:100%;
        max-width:420px;
        background:#fff;
        box-shadow:0 10px 30px rgba(0,0,0,.18);
        transform:translateX(100%);
        transition:transform .25s ease;
        z-index:1;
      }
      .sheet.show .sheet-panel{transform:translateX(0);}
    
      /* LGPD modal por cima de tudo */
      .modal-lgpd{z-index:200;}
      .no-scroll{overflow:hidden;}
    </style>

</head>
<body class="bg-gray-100 min-h-screen p-6 pt-24">
  
<!-- TOPBAR -->
<header class="fixed top-0 left-0 right-0 z-[80]">
  <div class="mx-auto max-w-3xl px-4 sm:px-6 py-4">
    <div class="flex items-center justify-between rounded-2xl bg-white/95 backdrop-blur shadow-lg ring-1 ring-black/5 px-4 py-3">
      <div class="flex items-center gap-3 min-w-0">
        <img src="/logo_emop_cohidro.jpg" alt="COHIDRO / EMOP"
             class="h-9 w-9 sm:h-10 sm:w-10 rounded-lg bg-white p-1 shadow object-contain">

        <div class="min-w-0">
          <!-- Linha 1: sempre -->
          <div class="text-sm font-semibold text-gray-800 truncate">
            <?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?>
          </div>

          <!-- Linha 2: só >= sm -->
          <div class="hidden sm:block text-xs text-gray-500 truncate">
            CPF <?= htmlspecialchars($cpf_fmt, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($diretoria, ENT_QUOTES, 'UTF-8') ?>
          </div>
        </div>
      </div>

      <!-- AÇÕES (Meus Relatórios + Sair) -->
      <div class="flex items-center gap-2 sm:gap-3">
        <!-- Meus Relatórios -->
        <button
          type="button"
          id="btnRelatoriosTop"
          onclick="toggleRelatorios()"
          class="inline-flex items-center gap-2 rounded-xl bg-cyan-600 px-3 sm:px-4 py-2 text-sm font-semibold text-white shadow hover:bg-cyan-700 transition"
          aria-controls="relatoriosSheet"
          aria-expanded="false"
          title="Meus Relatórios"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m6 6V7m-9 4h12M5 7h14M5 17h14" />
          </svg>
          <span class="hidden sm:inline">Meus Relatórios</span>
          <span class="ml-1 text-xs bg-white/20 rounded-full px-2 py-0.5">
            <?php echo count($meus_relatorios); ?>
          </span>
        </button>

        <!-- Sair -->
        <a
          href="/php/logout.php"
          class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-3 sm:px-4 py-2 text-sm font-semibold text-white shadow hover:bg-red-700 transition"
          title="Sair e retornar ao SSO"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 17l5-5-5-5M15 12H3m12 9a2 2 0 002-2V5a2 2 0 00-2-2h-4" />
          </svg>
          <span class="hidden sm:inline">Sair</span>
        </a>
      </div>
    </div>
  </div>
</header>

  <!-- MODAL LGPD (obrigatório) -->
  <div id="lgpdModal" class="modal modal-lgpd<?php echo $SHOW_LGPD_MODAL ? ' show' : ''; ?>" aria-hidden="<?php echo $SHOW_LGPD_MODAL ? 'false':'true'; ?>">
    <div class="mx-auto mt-4 md:mt-8 max-w-3xl">
      <!-- overlay não fecha -->
      <div class="relative bg-white rounded-2xl shadow-2xl ring-1 ring-black/5 overflow-hidden">
        <div class="bg-gradient-to-r from-cyan-600 to-blue-700 p-5">
          <div class="flex items-center gap-3">
            <img src="/logo_emop_cohidro.jpg" alt="COHIDRO / EMOP" class="h-10 w-10 rounded bg-white/90 p-1 shadow-md object-contain">
            <div class="flex-1">
              <h4 class="text-white text-xl font-semibold">Termo LGPD (Consentimento e Compromisso)</h4>
              <p class="text-cyan-100 text-xs opacity-90">Leitura obrigatória — aceite para continuar</p>
            </div>
          </div>
        </div>

        <div class="px-6 pt-5 pb-3">
          <div class="prose prose-sm max-w-none text-gray-800">
            <div class="max-h-[50vh] md:h-80 overflow-auto border rounded-lg p-4 bg-gray-50">
              <?php echo $termo_renderizado; ?>
            </div>
          </div>
          <div class="mt-4 flex items-start gap-3">
            <input id="lgpdAgree" type="checkbox" class="mt-1 h-4 w-4 border-gray-300 rounded" />
            <label for="lgpdAgree" class="text-sm text-gray-700">
              Declaro que li e concordo com os termos acima, comprometendo-me a cumpri-los integralmente.
            </label>
          </div>
        </div>

        <div class="px-6 pb-6 flex items-center justify-end gap-2">
          <button id="btnLgpdAccept" class="px-4 py-2 rounded-lg bg-cyan-600 text-white disabled:opacity-50 disabled:cursor-not-allowed"
                  disabled>
            Li e aceito
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- CONTEÚDO CENTRALIZADO (uma coluna) -->
  <div class="max-w-3xl mx-auto">
    <div class="bg-white p-4 md:p-8 rounded-lg shadow-xl">
      <div class="flex justify-center mb-6">
        <img src="/logo_emop_cohidro.jpg" alt="COHIDRO / EMOP" class="h-auto w-full max-w-[200px]">
      </div>
      <h2 class="text-2xl md:text-3xl font-bold text-center text-gray-800 mb-6 md:mb-8">Acompanhamento de Atividades</h2>

      <!-- FORMULÁRIO -->
      <form action="/php/aai_store.php" method="POST">
        <!-- Nome -->
        <div class="mb-5">
          <label for="nome" class="block text-gray-700 text-sm font-semibold mb-2">Nome:</label>
          <input type="text" name="nome" id="nome"
                value="<?php echo htmlspecialchars($nome); ?>"
                readonly
                class="w-full p-3 border border-gray-300 rounded-lg bg-gray-100 focus:outline-none">
        </div>

        <!-- CPF exibido + oculto -->
        <div class="mb-5">
          <label for="cpf_show" class="block text-gray-700 text-sm font-semibold mb-2">CPF:</label>
          <input type="text" id="cpf_show" value="<?php echo htmlspecialchars($cpf_fmt); ?>" readonly
                class="w-full p-3 border border-gray-300 rounded-lg bg-gray-100 focus:outline-none">
          <input type="hidden" id="cpf" name="cpf" value="<?php echo htmlspecialchars($cpf_raw); ?>">
        </div>

        <!-- Diretoria -->
        <div class="mb-5">
          <label for="diretoria" class="block text-gray-700 text-sm font-semibold mb-2">Diretoria:</label>
          <input type="text" id="diretoria" name="diretoria"
                value="<?php echo htmlspecialchars($diretoria); ?>"
                readonly
                class="w-full p-3 border border-gray-300 rounded-lg bg-gray-100 focus:outline-none">
        </div>

        <!-- Datas -->
        <div class="mb-5 grid grid-cols-1 md:grid-cols-2 gap-5">
          <div>
            <label for="data_inicial" class="block text-gray-700 text-sm font-semibold mb-2">Data Inicial:</label>
            <input type="date" name="data_inicial" id="data_inicial" readonly
                  class="w-full p-3 border border-gray-300 rounded-lg bg-gray-100 focus:outline-none">
          </div>
          <div>
            <label for="data_final" class="block text-gray-700 text-sm font-semibold mb-2">Data Final:</label>
            <input type="date" name="data_final" id="data_final" readonly
                  class="w-full p-3 border border-gray-300 rounded-lg bg-gray-100 focus:outline-none">
          </div>
        </div>

        <!-- Cards semanas -->
        <div class="mb-4">
          <div id="semanasGroup" class="flex flex-col md:flex-row gap-4">
            <?php foreach ($semanas as $i => $s): ?>
              <?php
                $isActive   = ($i === 0);
                $isSemanaAtual = !empty($s['atual']);

                // Regra de bloqueio da semana atual até quinta
                $bloqueada_por_quinta = ($isSemanaAtual && $bloquear_semana_atual_ate_quinta);

                $isDisabled = !empty($s['enviada']) || $bloqueada_por_quinta;

                $baseCls    = "week-btn group flex-1 grid place-items-center text-center rounded-xl px-4 py-4 min-h-[110px] border-2 transition";
                $clsActive  = "bg-cyan-500 text-white border-cyan-500 shadow";
                $clsIdle    = "border-gray-300 hover:border-cyan-400 bg-white text-gray-800";
                $clsDis     = "bg-gray-200 text-gray-400 border-gray-200 opacity-70 cursor-not-allowed";
                $classes    = $baseCls . ' ' . ($isDisabled ? $clsDis : ($isActive ? $clsActive : $clsIdle));

                if ($bloqueada_por_quinta) {
                  $titleAttr = ' title="Disponível para preenchimento somente a partir de quinta-feira desta semana ('.$data_quinta_atual_br.')."';
                } else {
                  $titleAttr  = $isDisabled ? ' title="Já enviado — edite em Meus Relatórios (até 24h)"' : '';
                }
              ?>
              <button
                type="button"
                id="<?= htmlspecialchars($s['id']); ?>"
                data-inicio="<?= htmlspecialchars($s['range']['inicio']); ?>"
                data-fim="<?= htmlspecialchars($s['range']['fim']); ?>"
                aria-pressed="<?= ($isActive && !$isDisabled) ? 'true' : 'false'; ?>"
                <?= $isDisabled ? 'aria-disabled="true" data-disabled="1" tabindex="-1"' : '' ?>
                onclick="selectSemana(this)"
                class="<?= $classes; ?>"<?= $titleAttr; ?>>
                <div class="space-y-1">
                  <div class="font-semibold leading-tight text-base md:text-lg">
                    <?= htmlspecialchars($s['rotulo']); ?>
                  </div>

                  <?php if (!empty($s['atual'])): ?>
                    <span class="inline-block rounded-md 
                      <?php
                        if ($bloqueada_por_quinta) {
                          echo 'bg-amber-50 text-amber-800 border border-amber-200';
                        } else {
                          echo ($isActive && !$isDisabled)
                            ? 'bg-white/95 text-gray-800'
                            : 'bg-cyan-50 text-cyan-700 border border-cyan-200';
                        }
                      ?>
                      text-[11px] px-2 py-0.5">
                      <?php
                        if ($bloqueada_por_quinta) {
                          echo 'Semana atual (liberada a partir de '.$data_quinta_atual_br.')';
                        } else {
                          echo 'Atual';
                        }
                      ?>
                    </span>
                  <?php endif; ?>

                  <?php if (!empty($s['enviada'])): ?>
                    <span class="inline-block rounded-md bg-gray-300 text-gray-700 text-[11px] px-2 py-0.5 border border-gray-300">
                      Enviado
                    </span>
                  <?php endif; ?>

                  <div class="text-sm opacity-80 leading-tight">
                    (<?= htmlspecialchars($s['range']['inicio_br']); ?> – <?= htmlspecialchars($s['range']['fim_br']); ?>)
                  </div>
                </div>
              </button>
            <?php endforeach; ?>
          </div>

          <?php if ($bloquear_semana_atual_ate_quinta): ?>
            <p class="mt-2 text-xs text-amber-700">
              O período da <strong>semana atual</strong>
              ficará disponível para preenchimento somente a partir de
              <strong><?php echo htmlspecialchars($data_quinta_atual_br); ?></strong>.
            </p>
          <?php endif; ?>
        </div>

        <!-- PENDENTES -->
        <div class="mb-6">
          <div class="flex flex-col items-stretch gap-3">
            <div class="flex-1">
              <label for="semanasPendentes" class="block text-gray-700 text-sm font-semibold mb-2">
                Semanas pendentes (da sua data de início em diante)
              </label>
              <select id="semanasPendentes"
                      class="w-full p-3 border border-gray-300 rounded-lg bg-white focus:outline-none"
                      onchange="aplicarSemanaPendente(this.value)">
                <?php if (empty($pendentes)): ?>
                  <option value="">Nenhuma pendência encontrada<?php
                    echo isset($data_inicio_dt) && $data_inicio_dt
                      ? " desde ".htmlspecialchars($data_inicio_dt->format('d/m/Y')) : ""; ?></option>
                <?php else: ?>
                  <option value="">Selecione uma semana pendente…</option>
                  <?php foreach ($pendentes as $p):
                    $value = htmlspecialchars($p['inicio'].'|'.$p['fim']);
                    $label = htmlspecialchars($p['rotulo'].' ('.$p['inicio_br'].' – '.$p['fim_br'].')');

                    $is_atual = ($value === htmlspecialchars($range_semana_atual_str));
                    $disabled_opt = ($bloquear_semana_atual_ate_quinta && $is_atual);
                  ?>
                    <option
                      value="<?= $value; ?>"
                      <?= $disabled_opt ? 'disabled' : ''; ?>>
                      <?= $label; ?>
                      <?php if ($disabled_opt): ?>
                        <?= ' — disponível a partir de '.$data_quinta_atual_br; ?>
                      <?php endif; ?>
                    </option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
            <?php if (isset($data_inicio_dt) && $data_inicio_dt): ?>
              <p class="text-xs text-gray-500">Considerando semanas a partir de <?= htmlspecialchars($data_inicio_dt->format('d/m/Y')); ?>.</p>
            <?php endif; ?>
          </div>
        </div>

        <!-- Atividades -->
        <div class="mb-5">
          <label for="atividades_realizadas" class="block text-gray-700 text-sm font-semibold mb-2">Atividades Realizadas:</label>
          <textarea name="atividades_realizadas" id="atividades_realizadas" rows="4" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none" required></textarea>
        </div>

        <div class="mb-5">
          <label for="atividades_previstas" class="block text-gray-700 text-sm font-semibold mb-2">Atividades Previstas:</label>
          <textarea name="atividades_previstas" id="atividades_previstas" rows="4" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none" required></textarea>
        </div>

        <div class="mb-5">
          <label for="pontos_relevantes" class="block text-gray-700 text-sm font-semibold mb-2">Pontos Relevantes:</label>
          <textarea name="pontos_relevantes" id="pontos_relevantes" rows="4" class="w-full p-3 border border-gray-300 rounded-lg focus:outline-none" required></textarea>
        </div>

        <!-- Enviar -->
        <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition">
          Enviar
        </button>

        <!-- Voltar -->
        <div class="mt-4 text-left">
          <a href="javascript:history.back()" class="text-blue-600 hover:underline font-medium">← Voltar</a>
        </div>
      </form>
    </div>
  </div>

    <!-- PAINEL DESLIZANTE: Meus Relatórios -->
    <div id="relatoriosSheet" class="sheet" aria-hidden="true">
    
      <!-- BACKDROP (fica abaixo do painel) -->
      <button
        type="button"
        class="sheet-backdrop"
        onclick="fecharRelatorios()"
        aria-label="Fechar"
      ></button>
    
      <div class="sheet-panel">
        <div class="h-full flex flex-col">
          <div class="px-5 py-4 border-b bg-white flex items-center justify-between">
            <div>
              <div class="text-lg font-semibold text-gray-800">Meus Relatórios</div>
              <div class="text-xs text-gray-500"><?php echo count($meus_relatorios); ?> enviados</div>
            </div>
    
            <!-- X (garante clique acima do backdrop) -->
            <button
              type="button"
              class="text-gray-500 hover:text-gray-700 relative z-10"
              onclick="fecharRelatorios()"
              title="Fechar"
            >✕</button>
          </div>
    
          <div class="flex-1 overflow-auto px-5 py-3">
            <?php if (empty($meus_relatorios)): ?>
              <p class="text-sm text-gray-500">Você ainda não enviou relatórios.</p>
            <?php else: ?>
              <ul class="divide-y divide-gray-200">
                <?php foreach ($meus_relatorios as $i => $rec):
                  $id = (int)$rec['id'];
                  $di = htmlspecialchars($rec['data_inicial']);
                  $df = htmlspecialchars($rec['data_final']);
                  $enviado_txt = $rec['data_registro'] ? (new DateTime($rec['data_registro']))->format('d/m/Y H:i') : '-';
                  $is_last = ($id === $ultimo_id);
                  $can_edit = ($is_last && $pode_editar_ultimo);
                ?>
                <li class="py-3 flex items-start justify-between gap-3">
                  <div>
                    <div class="text-sm font-medium text-gray-800">
                      <?php echo date('d/m/Y', strtotime($di)); ?> → <?php echo date('d/m/Y', strtotime($df)); ?>
                    </div>
                    <div class="text-xs text-gray-500">Enviado: <?php echo $enviado_txt; ?></div>
                    <?php if ($is_last && $can_edit): ?>
                      <div class="mt-0.5">
                        <span class="inline-block text-[10px] px-2 py-0.5 rounded-full
                          bg-emerald-100 text-emerald-700 border border-emerald-200">
                          Último envio (editável até 24h)
                        </span>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                      class="text-blue-600 hover:text-blue-800 text-sm font-semibold"
                      onclick="abrirModalVer(<?php echo $id; ?>)">
                      Ver
                    </button>
                    <?php if ($can_edit): ?>
                    <button type="button"
                      class="text-amber-600 hover:text-amber-800 text-sm font-semibold"
                      onclick="abrirModalVer(<?php echo $id; ?>, true)">
                      Editar
                    </button>
                    <?php endif; ?>
                  </div>
                </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

  <!-- MODAL VER/EDITAR -->
  <div id="viewModal" class="modal" aria-hidden="true">
    <div class="mx-auto mt-4 md:mt-10 max-w-4xl">
      <button class="absolute inset-0 w-full h-full cursor-default" onclick="fecharModal()" aria-label="Fechar"></button>
      <div role="dialog" aria-modal="true"
          class="relative bg-white rounded-2xl shadow-2xl ring-1 ring-black/5 overflow-hidden">
        <div class="bg-gradient-to-r from-cyan-600 to-blue-700 p-5">
          <div class="flex items-center gap-4">
            <img src="/logo_emop_cohidro.jpg"
                alt="COHIDRO / EMOP"
                class="h-10 w-10 md:h-12 md:w-12 rounded-lg bg-white/90 p-1 shadow-md object-contain">
            <div class="flex-1">
              <h4 class="text-white text-xl font-semibold">Relatório de Acompanhamento</h4>
              <p class="text-cyan-100 text-xs opacity-90">Visualização do relatório</p>
            </div>
            <button class="text-white/90 hover:text-white transition" onclick="fecharModal()" title="Fechar">
              ✕
            </button>
          </div>
        </div>

        <div class="px-6 pt-4">
          <div class="flex flex-wrap items-center gap-3">
            <span id="lblPeriodo"
                  class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 bg-gray-100 border border-gray-200 px-3 py-1.5 rounded-full">
            </span>
            <span id="lblEnviadoEm"
                  class="inline-flex items-center gap-2 text-sm text-gray-600 bg-white border border-gray-200 px-3 py-1.5 rounded-full">
            </span>
          </div>
        </div>

        <div class="px-6 pb-6 pt-4">
          <div id="viewMode" class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="col-span-1 md:col-span-1 bg-white rounded-xl border border-gray-200 p-4">
              <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Atividades Realizadas</div>
              <div id="vr_realizadas" class="mt-2 text-sm text-gray-800 whitespace-pre-line leading-relaxed"></div>
            </div>
            <div class="col-span-1 md:col-span-1 bg-white rounded-xl border border-gray-200 p-4">
              <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Atividades Previstas</div>
              <div id="vr_previstas" class="mt-2 text-sm text-gray-800 whitespace-pre-line leading-relaxed"></div>
            </div>
            <div class="col-span-1 md:col-span-1 bg-white rounded-xl border border-gray-200 p-4">
              <div class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Pontos Relevantes</div>
              <div id="vr_relevantes" class="mt-2 text-sm text-gray-800 whitespace-pre-line leading-relaxed"></div>
            </div>
          </div>

          <form id="editForm" class="hidden space-y-4 mt-2" onsubmit="return salvarEdicao(event)">
            <input type="hidden" id="edit_id" name="id">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="text-xs text-gray-500">Data inicial</label>
                <input type="date" id="edit_di" class="w-full p-2 border rounded bg-gray-100" readonly>
              </div>
              <div>
                <label class="text-xs text-gray-500">Data final</label>
                <input type="date" id="edit_df" class="w-full p-2 border rounded bg-gray-100" readonly>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div class="md:col-span-1">
                <label class="text-sm font-semibold text-gray-700">Atividades Realizadas</label>
                <textarea id="edit_realizadas" name="atividades_realizadas" rows="6"
                          class="w-full p-3 border rounded focus:outline-none focus:ring-2 focus:ring-cyan-500" required></textarea>
              </div>
              <div class="md:col-span-1">
                <label class="text-sm font-semibold text-gray-700">Atividades Previstas</label>
                <textarea id="edit_previstas" name="atividades_previstas" rows="6"
                          class="w-full p-3 border rounded focus:outline-none focus:ring-2 focus:ring-cyan-500" required></textarea>
              </div>
              <div class="md:col-span-1">
                <label class="text-sm font-semibold text-gray-700">Pontos Relevantes</label>
                <textarea id="edit_relevantes" name="pontos_relevantes" rows="6"
                          class="w-full p-3 border rounded focus:outline-none focus:ring-2 focus:ring-cyan-500" required></textarea>
              </div>
            </div>
          </form>
        </div>

        <div class="px-6 pb-6 flex flex-col-reverse md:flex-row md:items-center md:justify-between gap-3">
          <div class="flex items-center gap-2">
            <button type="button" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50"
                    onclick="fecharModal()">Fechar</button>
          </div>
          <div class="flex items-center gap-2">
            <button id="btnEditar" type="button"
                    class="hidden px-4 py-2 rounded-lg bg-amber-600 text-white hover:bg-amber-700"
                    onclick="toggleEdicao(true)">
              Editar
            </button>
            <button id="btnSalvar" form="editForm" type="submit"
                    class="hidden px-4 py-2 rounded-lg bg-cyan-600 text-white hover:bg-cyan-700">
              Salvar alterações
            </button>
            <button id="btnCancelarEdicao" type="button"
                    class="hidden px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50"
                    onclick="toggleEdicao(false)">
              Cancelar
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>

<script>
  // ==================== LGPD ====================
  (function(){
    const show = <?php echo $SHOW_LGPD_MODAL ? 'true' : 'false'; ?>;
    const modal = document.getElementById('lgpdModal');
    const agree = document.getElementById('lgpdAgree');
    const btn   = document.getElementById('btnLgpdAccept');

    if (show) { document.body.classList.add('no-scroll'); }
    if (agree) {
      agree.addEventListener('change', ()=>{ btn.disabled = !agree.checked; });
    }
    if (btn) {
      btn.addEventListener('click', async ()=>{
        if (btn.disabled) return;
        btn.disabled = true;

        const fd = new FormData();
        fd.append('agree', '1');
        fd.append('cpf', '<?php echo htmlspecialchars($cpf_raw, ENT_QUOTES, "UTF-8"); ?>');
        fd.append('nome', '<?php echo htmlspecialchars($nome, ENT_QUOTES, "UTF-8"); ?>');
        fd.append('diretoria', '<?php echo htmlspecialchars($diretoria, ENT_QUOTES, "UTF-8"); ?>');
        fd.append('version_hash', '<?php echo $version_hash; ?>');
        fd.append('termo_text', <?php echo json_encode($termo_renderizado, JSON_UNESCAPED_UNICODE); ?>);

        try{
          const resp = await fetch('/php/lgpd_accept.php', { method:'POST', body: fd });
          const j = await resp.json();
          if (!j.ok) { alert(j.msg || 'Não foi possível registrar o aceite.'); btn.disabled = false; return; }
          // Fecha o modal e libera a página
          modal.classList.remove('show');
          document.body.classList.remove('no-scroll');
        }catch(e){
          alert('Erro de rede ao registrar o aceite.');
          btn.disabled = false;
        }
      });
    }
  })();

  // ==================== UI semanas ====================
  const ACTIVE_CLASSES = ['bg-cyan-500','text-white','border-cyan-500','shadow-lg','ring-2','ring-cyan-300'];
  const INACTIVE_CLASSES = ['bg-white','text-gray-800','border-gray-300'];

  function clearActiveStyles(btn) {
    btn.classList.remove(...ACTIVE_CLASSES,'shadow','shadow-md','ring','ring-1');
    INACTIVE_CLASSES.forEach(c => { if (!btn.classList.contains(c)) btn.classList.add(c); });
    btn.setAttribute('aria-pressed','false');
  }
  function applyActiveStyles(btn) {
    btn.classList.remove(...INACTIVE_CLASSES);
    btn.classList.add(...ACTIVE_CLASSES);
    btn.setAttribute('aria-pressed','true');
  }
  function selectSemana(btn) {
    // Impede clique em semanas já enviadas OU bloqueadas até quinta
    if (btn.dataset.disabled === '1') return;

    const group = document.getElementById('semanasGroup');
    group.querySelectorAll('.week-btn').forEach(clearActiveStyles);
    applyActiveStyles(btn);
    document.getElementById('data_inicial').value = btn.dataset.inicio;
    document.getElementById('data_final').value   = btn.dataset.fim;
  }
  function aplicarSemanaPendente(value){
    if(!value){ return; }
    const [ini,fim] = value.split('|');
    document.getElementById('data_inicial').value = ini;
    document.getElementById('data_final').value   = fim;
    const cards = document.querySelectorAll('.week-btn');
    let matched = false;
    cards.forEach(b=>{
      if (b.dataset.inicio === ini && b.dataset.fim === fim){
        selectSemana(b); matched = true;
      }
    });
    if(!matched){ cards.forEach(clearActiveStyles); }
  }
  function wireKeyboard() {
    document.querySelectorAll('.week-btn').forEach(b=>{
      b.setAttribute('role','button'); 
      // se estiver desabilitado, não entra no tab
      b.setAttribute('tabindex', b.dataset.disabled === '1' ? '-1' : '0');
      b.addEventListener('keydown', (e)=>{
        if (b.dataset.disabled === '1') return;
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectSemana(b); }
      });
    });
  }
  document.addEventListener('DOMContentLoaded', () => {
    const hoje = new Date().toISOString().split('T')[0];
    document.getElementById('data_inicial').setAttribute('max', hoje);
    document.getElementById('data_final').setAttribute('max', hoje);

    wireKeyboard();

    // Seleciona o primeiro card disponível (não enviado e não bloqueado)
    const cards = Array.from(document.querySelectorAll('.week-btn'));
    const firstEnabled = cards.find(b => b.dataset.disabled !== '1');
    if (firstEnabled) {
      selectSemana(firstEnabled);
    }
  });

  // ===== Modal (ver/editar) =====
  let MODO_EDICAO = false;
  function abrirModalVer(id, editar=false){
    const sheet = document.getElementById('relatoriosSheet');
    const wasOpen = sheet && sheet.classList.contains('show');
    try { fecharRelatorios(); } catch(e) {}

    const delay = wasOpen ? 260 : 0;

    const openModal = () => {
      toggleEdicao(false);
      document.getElementById('btnEditar').classList.add('hidden');
      document.getElementById('btnSalvar').classList.add('hidden');
      document.getElementById('btnCancelarEdicao').classList.add('hidden');

      fetch(`/php/aai_get.php?id=${id}&cpf=<?php echo urlencode($cpf_raw); ?>`)
        .then(r=>r.json())
        .then(data=>{
          if(!data || !data.ok){ alert(data?.msg || 'Falha ao carregar.'); return; }
          const rec = data.rec;

          document.getElementById('lblPeriodo').textContent =
            `Período: ${fmtBr(rec.data_inicial)} → ${fmtBr(rec.data_final)}`;
          document.getElementById('lblEnviadoEm').textContent =
            `Enviado em: ${rec.data_registro_br || '-'}`;

          document.getElementById('vr_realizadas').textContent = rec.atividades_realizadas || '';
          document.getElementById('vr_previstas').textContent  = rec.atividades_previstas || '';
          document.getElementById('vr_relevantes').textContent = rec.pontos_relevantes || '';

          document.getElementById('edit_id').value = rec.id;
          document.getElementById('edit_di').value = rec.data_inicial;
          document.getElementById('edit_df').value = rec.data_final;
          document.getElementById('edit_realizadas').value = rec.atividades_realizadas || '';
          document.getElementById('edit_previstas').value  = rec.atividades_previstas || '';
          document.getElementById('edit_relevantes').value = rec.pontos_relevantes || '';

          const pode = (data.pode_editar === true);
          document.getElementById('btnEditar').classList.toggle('hidden', !pode);

          toggleEdicao(!!editar && pode);

          document.getElementById('viewModal').classList.add('show');
        })
        .catch(()=>alert('Erro de rede.'));
    };

    setTimeout(openModal, delay);
  }
  function fecharModal(){ document.getElementById('viewModal').classList.remove('show'); }
  function toggleEdicao(flag){
    const pode = !document.getElementById('btnEditar').classList.contains('hidden');
    const ativar = !!flag && pode;

    MODO_EDICAO = ativar;

    document.getElementById('viewMode').classList.toggle('hidden', MODO_EDICAO);
    document.getElementById('editForm').classList.toggle('hidden', !MODO_EDICAO);

    document.getElementById('btnEditar').classList.toggle('hidden', MODO_EDICAO || !pode);
    document.getElementById('btnSalvar').classList.toggle('hidden', !MODO_EDICAO);
    document.getElementById('btnCancelarEdicao').classList.toggle('hidden', !MODO_EDICAO);
  }
  function salvarEdicao(e){
    e.preventDefault();
    const id = document.getElementById('edit_id').value;
    const payload = new FormData();
    payload.append('id', id);
    payload.append('cpf', '<?php echo htmlspecialchars($cpf_raw); ?>');
    payload.append('atividades_realizadas', document.getElementById('edit_realizadas').value);
    payload.append('atividades_previstas',  document.getElementById('edit_previstas').value);
    payload.append('pontos_relevantes',     document.getElementById('edit_relevantes').value);

    fetch('/php/aai_update.php', { method:'POST', body: payload })
      .then(r=>r.json())
      .then(j=>{
        if(!j.ok){ alert(j.msg || 'Não foi possível salvar.'); return; }
        alert('Alterações salvas!');
        location.reload();
      })
      .catch(()=>alert('Erro de rede.'));
    return false;
  }
  function fmtBr(ymd){
    if(!ymd) return '';
    const [y,m,d] = ymd.split('-');
    return `${d}/${m}/${y}`;
  }

  // ===== Sheet (Meus Relatórios) =====
    function isLgpdOpen(){
      const lgpd = document.getElementById('lgpdModal');
      return lgpd && lgpd.classList.contains('show');
    }
    
    function setRelatoriosOpen(open){
      const sheet = document.getElementById('relatoriosSheet');
      const btn   = document.getElementById('btnRelatoriosTop');
      if (!sheet) return;
    
      sheet.classList.toggle('show', !!open);
      sheet.setAttribute('aria-hidden', open ? 'false' : 'true');
    
      if (btn){
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
    
      // trava scroll apenas quando sheet aberto (sem atrapalhar LGPD)
      if (open){
        document.body.classList.add('no-scroll');
      } else {
        if (!isLgpdOpen()) document.body.classList.remove('no-scroll');
      }
    }
    
    function abrirRelatorios(){ setRelatoriosOpen(true); }
    function fecharRelatorios(){ setRelatoriosOpen(false); }
    
    function toggleRelatorios(){
      const sheet = document.getElementById('relatoriosSheet');
      const open = sheet && sheet.classList.contains('show');
      setRelatoriosOpen(!open);
    }
    
    // Fechar no ESC
    document.addEventListener('keydown', (e)=>{
      if (e.key === 'Escape'){
        const sheet = document.getElementById('relatoriosSheet');
        if (sheet && sheet.classList.contains('show')) fecharRelatorios();
      }
    });

</script>
</body>
</html>
