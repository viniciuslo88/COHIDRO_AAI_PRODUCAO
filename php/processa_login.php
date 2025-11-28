<?php
//require_once __DIR__ . '/session.php';
require_once __DIR__ . '/conn.php';

// ❌ REMOVIDO: isso causava a mensagem "success" aparecendo na tela
// echo($status);

//transformando variaveis POST em variaveis php
$cpf_original = $_POST['cpf'] ?? '';

// Remove formatação (pontos, hífens, espaços)
$cpf = preg_replace('/\D/', '', $cpf_original);

$sql = "SELECT cpf, access_level, nome FROM colaboradores WHERE cpf = '$cpf'";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<br>CPF: " . $row["cpf"] . " - Nivel de Acesso: " . $row["access_level"];
        $access_level = $row["access_level"];
        $nome = $row["nome"];
    }
    
    // REFATORADO: redireciona baseado no nível de acesso
    if ($access_level == 1) {
        header("Location: ../form_atividades.php?cpf=" . urlencode($cpf));
        exit;
    } elseif ($access_level == 2 || $access_level == 3) {
        header("Location: ../login_senha.php?cpf=" . urlencode($cpf) . "&na=" . urlencode($access_level) . "&nome=" . urlencode($nome));
        exit;
    } else {
        echo "<br>Nível de acesso inválido: $access_level";
    }
    
} else {
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <title>CPF não encontrado</title>
    </head>
    <body class="bg-light d-flex justify-content-center align-items-center" style="height:100vh;">
        
        <div class="container" style="max-width: 450px;">
            <div class="alert alert-danger shadow-sm text-center" role="alert" style="border-radius:10px;">
                <h5 class="alert-heading">
                    ❌ CPF não encontrado
                </h5>
                <p class="mb-3">
                    O CPF informado <strong><?= htmlspecialchars($cpf_original) ?></strong> 
                    não está cadastrado no sistema.
                </p>

                <a href="../login_cpf.php" class="btn btn-danger w-100">
                    <i class="bi bi-arrow-left-circle"></i> Voltar
                </a>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
    exit;
}

?>
