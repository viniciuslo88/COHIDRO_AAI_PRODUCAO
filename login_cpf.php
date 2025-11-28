<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Acesso por CPF — COHIDRO BI</title>
  <!-- Favicon -->
    <link rel="icon" href="/cohidro-favicon-16x16.png" type="image/png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background:#f5f6fa; }
    .login-card{
      max-width: 420px;
      margin: 6% auto;
      padding: 2rem;
      border-radius: 1rem;
      background: #fff;
      box-shadow: 0 10px 30px rgba(0,0,0,.08);
      border: 1px solid rgba(0,0,0,.04);
    }
    .form-text{ font-size:.9rem; color:#6b7280; }
    .invalid{ border-color:#dc3545 !important; }
    .invalid-feedback{ display:none; }
    .invalid + .invalid-feedback{ display:block; }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="text-center mb-3">
      <img src="/Logo_Cohidro_Alta.png" alt="Logo" style="max-height:50px">
      <br><br>
      <div class="text-muted fw-semibold">Acessar plataforma</div>
    </div>

    <?php if (!empty($msg)): ?>
      <div id="msg" class="alert alert-danger mb-3"><?= htmlspecialchars($msg) ?></div>
    <?php else: ?>
      <div id="msg" class="alert" style="display:none"></div>
    <?php endif; ?>

    <form id="formLogin" action="/php/processa_login.php" method="post" autocomplete="on" novalidate>
      <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect ?? '') ?>">
      <div class="mb-3">
        <label for="cpf" class="form-label">CPF</label>
        <input
          type="text"
          id="cpf"
          name="cpf"
          class="form-control"
          inputmode="numeric"
          maxlength="14"
          placeholder="000.000.000-00"
          value="<?= htmlspecialchars($cpfForm ?? '') ?>"
          autofocus required
        >
        <div class="form-text">Digite seu CPF</div>
        <div class="invalid-feedback">CPF inválido. Verifique e tente novamente.</div>
      </div>

      <div class="d-grid">
        <button type="submit" class="btn btn-primary fw-semibold">Continuar</button>
      </div>
    </form>
  </div>

  <script>
    // ====== Máscara e validação de CPF no front-end ======
    const onlyDigits = (s) => (s || '').replace(/\D+/g, '');
    function formatCPF(v){
      const d = onlyDigits(v).slice(0,11);
      let out = '';
      if (d.length > 0) out = d.slice(0,3);
      if (d.length >= 4) out += '.' + d.slice(3,6);
      if (d.length >= 7) out += '.' + d.slice(6,9);
      if (d.length >= 10) out += '-' + d.slice(9,11);
      return out;
    }
    function isValidCPF(cpf){
      const s = onlyDigits(cpf);
      if (s.length !== 11) return false;
      if (/^(\d)\1{10}$/.test(s)) return false;
      for (let t = 9; t < 11; t++) {
        let d = 0;
        for (let c = 0; c < t; c++) d += parseInt(s[c],10) * ((t + 1) - c);
        d = ((10 * d) % 11) % 10;
        if (parseInt(s[t],10) !== d) return false;
      }
      return true;
    }

    const $cpf  = document.getElementById('cpf');
    const $form = document.getElementById('formLogin');
    const $msg  = document.getElementById('msg');

    if ($cpf && $cpf.value) $cpf.value = formatCPF($cpf.value);

    $cpf.addEventListener('input', () => {
      const before = $cpf.value;
      $cpf.value = formatCPF(before);
      $cpf.classList.remove('invalid');
      if ($msg && !$msg.classList.contains('alert-danger')) $msg.style.display = 'none';
    });

    $form.addEventListener('submit', (e) => {
      if (!isValidCPF($cpf.value)) {
        e.preventDefault();
        $cpf.classList.add('invalid');
        $msg.className = 'alert alert-danger';
        $msg.textContent = 'CPF inválido.';
        $msg.style.display = 'block';
        $cpf.focus();
      }
    });
  </script>
</body>
</html>
