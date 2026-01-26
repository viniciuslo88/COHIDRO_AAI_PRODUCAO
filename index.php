<?php require_once __DIR__ . "/partials/header.php";
require_once __DIR__ . "/partials/topbar.php"; ?>
<!--require_once __DIR__ . '/php/sso_guard.php';
$u = sso_require_login('aai');
-->


<?php
require_once __DIR__ . "/php/conn.php";
date_default_timezone_set('America/Sao_Paulo');
?>

<body>
  <div class="app-wrapper">
    <div class="app-main">
      <?php require_once __DIR__ . "/partials/sidebar.php"; ?>

      <main class="content p-3 p-lg-4 bg-body">
        <div class="iframe-wrapper">
          <iframe
            id="streamlitFrame"
            class="embed-dashboard"
            src="https://streamlit2.gerenciamentocohidro.com.br?embed=true"
            frameborder="0"
            loading="lazy"
            allowfullscreen
          ></iframe>
        </div>

        <?= $content ?? '' ?>

        <?php require_once __DIR__ . "/partials/footer.php"; ?>
      </main>
    </div>
  </div>

  <button type="button" class="fab-menu" id="btnToggleSidebar" aria-label="Recolher menu" aria-pressed="false">
    <i class="bi bi-layout-sidebar-inset"></i>
    <span class="fab-text">Recolher menu</span>
  </button>

  <style>
    /* ===== Altura/scroll globais ===== */
    html, body { height: 100%; }
    body { overflow: auto; } /* libera rolagem do documento */

    /* ===== Grid principal ===== */
    :root { --coh-sidebar-w: 280px; }

    .app-wrapper {
      min-height: calc(var(--vh, 1vh) * 100); /* vh corrigido para mobile */
      display: flex;
      flex-direction: column;
    }

    .app-main {
      flex: 1 1 auto;
      display: grid;
      grid-template-columns: 1fr;
      min-height: 0; /* permite filhos com overflow funcionarem */
    }

    @media (min-width: 992px) {
      .app-main { grid-template-columns: var(--coh-sidebar-w) 1fr; }
    }

    /* ===== Sidebar ===== */
    .sidebar{
      flex: 0 0 var(--coh-sidebar-w);
      width: var(--coh-sidebar-w);
      height: calc(var(--vh, 1vh) * 100); /* altura cheia */
      border-right: 1px solid var(--bs-border-color);
      transition: width .2s ease, flex-basis .2s ease, padding .2s ease, margin .2s ease, border .2s ease, transform .2s ease;
      overflow-y: auto; /* scroll próprio */
      overflow-x: hidden;
    }

    /* Recolher sidebar (desktop) */
    body.sidebar-collapsed .sidebar{
      width:0!important;flex-basis:0!important;padding:0!important;margin:0!important;border:0!important;
      overflow:hidden!important;pointer-events:none!important;transform:translateX(-16px);
    }

    /* ===== Conteúdo ===== */
    main.content {
      display: flex;
      flex-direction: column;
      min-width: 0;
      height: calc(var(--vh, 1vh) * 100); /* ocupa a viewport toda */
      overflow: auto; /* rolagem do conteúdo quando necessário */
    }

    /* ===== Iframe ===== */
    .iframe-wrapper{
      position: relative;
      flex: 1 1 auto; /* ocupa o espaço livre */
      min-height: 0;
      width: 100%;
      overflow: hidden; /* evita barras laterais extras */
    }

    .embed-dashboard{
      display: block;
      width: 100%;
      height: 100%;   /* preenche a wrapper */
      min-height: 420px;
      border: 0;
    }

    @media (min-width: 992px) {
      .embed-dashboard { min-height: 700px; }
    }

    /* ===== Botão pílula azul (FAB) ===== */
    .fab-menu{
      position:fixed;left:16px;bottom:20px;z-index:1050;
      display:inline-flex;align-items:center;gap:10px;
      padding:9px 15px;border:0;border-radius:9999px;font-weight:600;
      color:#fff;background:#1666ff;box-shadow:0 12px 28px rgba(2,6,23,.20);
      transition:transform .2s,box-shadow .2s;
    }
    .fab-menu:hover{transform:translateY(-2px);box-shadow:0 16px 32px rgba(2,6,23,.25);}
    .fab-menu .bi{font-size:1.05rem;}
    :root[data-bs-theme="dark"] .fab-menu{background:#1e4fff;box-shadow:0 12px 28px rgba(0,0,0,.45);}
    @media(max-width:575.98px){.fab-menu{left:12px;bottom:14px;padding:8px 12px;}}
  </style>

  <script>
    /* ===== Fix 100vh no mobile (iOS/Android) ===== */
    (function setVhUnit(){
      const set = ()=> {
        const vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', `${vh}px`);
      };
      set();
      window.addEventListener('resize', set, { passive: true });
      window.addEventListener('orientationchange', set, { passive: true });
    })();

    // ===== Toggle da sidebar (Desktop x Mobile) =====
    (()=>{
      const btn = document.getElementById('btnToggleSidebar');
      if (!btn) return;

      const txt = btn.querySelector('.fab-text');
      const icn = btn.querySelector('i');
      const main = document.querySelector('.app-main');
      const KEY = 'coh.sidebar.collapsed';
      const breakpoint = 992; // lg

      const offcanvasEl = document.getElementById('offcanvasSidebar');
      if (!offcanvasEl) { console.error('Elemento #offcanvasSidebar não encontrado.'); }
      const bootstrapOffcanvas = (typeof bootstrap !== 'undefined')
        ? new bootstrap.Offcanvas(offcanvasEl)
        : null;

      const applyDesktopState = (isCollapsed) => {
        document.body.classList.toggle('sidebar-collapsed', isCollapsed);
        if(txt) txt.textContent = isCollapsed ? 'Expandir menu' : 'Recolher menu';
        if(icn) icn.className = isCollapsed ? 'bi bi-layout-sidebar-reverse' : 'bi bi-layout-sidebar-inset';
        if(main) main.style.gridTemplateColumns = isCollapsed ? '0 1fr' : 'var(--coh-sidebar-w, 280px) 1fr';
      };

      const applyMobileState = () => {
        if(txt) txt.textContent = 'Menu';
        if(icn) icn.className = 'bi bi-list';
        if(main) main.style.gridTemplateColumns = '1fr';
        document.body.classList.remove('sidebar-collapsed');
      };

      const handleToggle = (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (window.innerWidth < breakpoint) {
          if(bootstrapOffcanvas) { bootstrapOffcanvas.toggle(); }
        } else {
          const isNowCollapsed = !document.body.classList.contains('sidebar-collapsed');
          applyDesktopState(isNowCollapsed);
          localStorage.setItem(KEY, isNowCollapsed ? '1' : '0');
        }
      };

      const adjustLayout = () => {
        if (window.innerWidth < breakpoint) {
          applyMobileState();
        } else {
          applyDesktopState(localStorage.getItem(KEY) === '1');
        }
      };

      btn.addEventListener('click', handleToggle);
      window.addEventListener('resize', adjustLayout, { passive: true });
      adjustLayout();
    })();
  </script>
</body>
</html>
