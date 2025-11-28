<?php
// partials/topbar.php

require_once __DIR__ . '/../php/session_check.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$cpf  = $_SESSION['cpf']  ?? null;
$nome = $_SESSION['nome'] ?? null;

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<nav class="navbar bg-body border-bottom sticky-top">
  <div class="container-fluid d-flex flex-column flex-md-row align-items-center">

    <!-- Logo -->
    <a class="navbar-brand fw-semibold" href="#">
      <img src="Logo_Cohidro_Alta.png" alt="logo" style="height:40px;width:auto;">
    </a>

    <!-- Botão do usuário -->
    <div class="topbar-user d-flex mt-2 mt-md-0">
      <div class="dropdown position-relative">
        <a id="userMenu"
           href="#"
           class="btn btn-outline-success dropdown-toggle d-flex align-items-center"
           role="button"
           data-bs-toggle="dropdown"
           aria-expanded="false">
          <i class="bi bi-person-circle me-1"></i>
          <?= $nome ? h($nome) : 'Usuário'; ?>
        </a>

        <ul id="userMenuDropdown" class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
          <li class="px-3 py-2 small text-secondary">
            <?php if ($nome): ?><div><strong><?= h($nome) ?></strong></div><?php endif; ?>
            <?php if ($cpf):  ?><div>CPF: <?= h($cpf) ?></div><?php endif; ?>
          </li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="/php/alterar_senha.php"><i class="bi bi-key me-2"></i>Alterar senha</a></li>
          <li><a class="dropdown-item" href="/php/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Sair</a></li>
        </ul>
      </div>
    </div>

  </div>
</nav>

<style>
  /* Centraliza SÓ no mobile; no desktop fica à direita */
  .topbar-user {
    width: 100%;
    justify-content: center;   /* mobile: centralizado */
  }
  @media (min-width: 768px) {  /* md+ */
    .topbar-user {
      width: auto;             /* desktop: largura natural */
      margin-left: auto;       /* empurra para a direita */
      justify-content: flex-end;
    }
  }

  /* Evita dropdown “sumir” atrás de outros elementos */
  .navbar .dropdown-menu { z-index: 1080; }
</style>

<script>
/*
  Inicialização resiliente do dropdown:
  - Se Bootstrap (bundle) estiver disponível, usa o plugin oficial.
  - Se não estiver, ativa um fallback manual (abre/fecha no clique).
*/
(function () {
  var btn  = document.getElementById('userMenu');
  var menu = document.getElementById('userMenuDropdown');
  if (!btn || !menu) return;

  function openMenu() {
    menu.classList.add('show');
    btn.setAttribute('aria-expanded', 'true');

    // Posicionamento básico quando sem Popper (fallback)
    menu.style.position = 'absolute';
    menu.style.top  = (btn.offsetHeight + 6) + 'px';
    menu.style.right = '0';
    menu.style.left  = 'auto';
  }
  function closeMenu() {
    menu.classList.remove('show');
    btn.setAttribute('aria-expanded', 'false');
  }

  // Se Bootstrap bundle estiver presente, usa-o e sai
  if (window.bootstrap && bootstrap.Dropdown) {
    try {
      new bootstrap.Dropdown(btn, { popperConfig: { strategy: 'fixed' }});
      return;
    } catch (e) {}
  }

  // Fallback manual (sem Bootstrap JS)
  btn.addEventListener('click', function (ev) {
    ev.preventDefault();
    ev.stopPropagation();
    if (menu.classList.contains('show')) {
      closeMenu();
    } else {
      openMenu();
    }
  });

  // Fecha ao clicar fora ou perder foco da janela
  document.addEventListener('click', function (ev) {
    if (!menu.classList.contains('show')) return;
    if (!menu.contains(ev.target) && ev.target !== btn) closeMenu();
  });
  window.addEventListener('blur', closeMenu);
})();
</script>
