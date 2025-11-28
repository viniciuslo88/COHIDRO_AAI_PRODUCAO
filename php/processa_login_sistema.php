<?php
//require_once __DIR__ . '/session.php';
require_once __DIR__ . '/conn.php';
//include("conn.php");
echo($status);

//transformando variaveis POST em variaveis php
$cpf_original = $_GET['cpf'] ?? '';
$senha_informada = $_POST['senha'] ?? '';

$nome = $_GET['nome'];


// Remove formatação (pontos, hífens, espaços)
$cpf = preg_replace('/\D/', '', $cpf_original);


// TRECHO DE DEBUGAÇÃO
//echo "<br>CPF original: '$cpf_original'";
//echo "<br>CPF limpo: '$cpf'";

// resto igual ao seu código...
if ($status == "success") {
//    header("Location: ../index.php");
//    exit;
}
else {
//    header("Location: ../login.php");
//    exit;
}

$sql = "SELECT cpf, access_level, senha, nome FROM colaboradores WHERE cpf = '$cpf_original'";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<br>CPF: " . $row["cpf"] . " - Nivel de Acesso: " . $row["access_level"];
        $access_level = $row["access_level"]; // captura o nível de acesso
        $nome = $row["nome"]; // captura o nome
        $senha_bd = $row["senha"]; // captura a senha
    }
    
    // REFATORADO: redireciona baseado no nível de acesso
    if ($access_level == 1) {
        echo "<br>Redirecionando para formulário (Nível 1)...";
         header("Location: ../form_atividades.php?cpf=" . urlencode($cpf));
         exit;
    } elseif ($access_level == 2 || $access_level == 3 && $senha_bd == $senha_informada) {
        echo "<br>Redirecionando para painel admin (Nível 2/3)...";
        echo $nome;
    //    exit;
        header("Location: /php/auth_check.php?cpf=" . urlencode($cpf) . "&nome=" . urlencode($nome));
        exit;
    } else {
        echo "<br>Nível de acesso inválido: $access_level";
         header("Location: ../login.php");
         exit;
    }
    
} else {
    echo "<br>CPF não encontrado no sistema.";
     header("Location: ../login.php");
     exit;
}
?>
