<?php
$nome = $_GET["nome"];
$cpf = $_GET["cpf"];
?>

<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <title>Login com Senha</title>
  <!-- Favicon -->
    <link rel="icon" href="/cohidro-favicon-16x16.png" type="image/png">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .login-card {
      max-width: 420px;
      margin: 6% auto;
      padding: 2.5rem;
      border-radius: 1rem;
      background: #fff;
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
      animation: fadeIn 0.6s ease-in-out;
    }
    .login-card h4 {
      font-weight: 600;
    }
    .form-control:focus {
      border-color: #4f73ff;
      box-shadow: 0 0 0 0.2rem rgba(79,115,255,0.25);
    }
    .btn-custom {
      background: #4f73ff;
      border: none;
      font-weight: 500;
    }
    .btn-custom:hover {
      background: #3d5ed7;
    }
    .signup-link a {
      text-decoration: none;
      font-weight: 500;
      color: #4f73ff;
    }
    .signup-link a:hover {
      text-decoration: underline;
    }
    @keyframes fadeIn {
      from {opacity: 0; transform: translateY(20px);}
      to {opacity: 1; transform: translateY(0);}
    }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="text-center mb-4">
      <h4>Olá, <?php echo htmlspecialchars($nome) ?></h4>
      <p class="text-muted mb-0">Digite sua senha para continuar</p>
    </div>

    <form method="post" action="/php/processa_login_sistema.php?cpf=<?php echo urlencode($cpf) ?>&nome=<?php echo urlencode($nome) ?>">
      <div class="mb-3">
        <label for="senha" class="form-label">Senha</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
          <input type="password" class="form-control" id="senha" name="senha" placeholder="Digite sua senha" required>
        </div>
      </div>
      <div class="d-grid mt-4">
        <button type="submit" class="btn btn-custom btn-lg">Entrar</button>
      </div>
    </form>

    <div class="text-center mt-4 signup-link">
      <small>Não tem cadastro? <a href="cadastro.php?cpf=<?php echo $cpf ?>">Cadastre-se aqui</a></small>
    </div>
  </div>
</body>
</html>
