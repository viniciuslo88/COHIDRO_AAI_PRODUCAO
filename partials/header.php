<!doctype html>
<html lang="pt-br" data-bs-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Cohidro BI · Gerenciamento de Atividades</title>

    <!-- Favicon -->
    <link rel="icon" href="/cohidro-favicon-16x16.png" type="image/png">

    <!-- Bootstrap 5.3.x CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons (opcional) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
      /* ===== Layout base: sidebar fixa + conteúdo scrollável ===== */
      html, body { height: 100%; }
      /* IMPORTANTE: libere o scroll do documento */
      body { overflow: auto; }

      .app-wrapper { height: 100%; display: grid; grid-template-rows: auto 1fr; }

      /* Usa a classe real da sua sidebar (.coh-sidebar) no grid */
      :root { --coh-sidebar-w: 280px; }
      .app-main {
        height: 100%;
        display: grid;
        grid-template-columns: var(--coh-sidebar-w) 1fr;
      }

      /* Sidebar fixa (a sua) com rolagem independente */
      .coh-sidebar {
        height: 100%;
        overflow-y: auto;
        border-right: 1px solid var(--bs-border-color);
      }

      /* Estado recolhido: o grid zera a coluna da sidebar */
      body.sidebar-collapsed .app-main {
        grid-template-columns: 0 1fr;
      }

      /* Conteúdo principal scrollável */
      .content { height: 100%; overflow: auto; }

      /* Em telas pequenas, a sidebar pode ser escondida (se desejar manter) */
      @media (max-width: 991.98px) {
        .app-main { grid-template-columns: 1fr; }
        .coh-sidebar { display: none; } /* sua outra página usa offcanvas; aqui só ocultamos */
      }

      /* Helpers visuais */
      .card { border-radius: 1rem; }
      .table thead th { white-space: nowrap; }
    </style>
  </head>
