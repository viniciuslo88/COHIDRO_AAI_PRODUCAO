<?php
// Atualiza SOMENTE o último relatório do CPF e SOMENTE até 24h após data_registro
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . "/conn.php";

$id  = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$cpf = preg_replace('/\D/','', $_POST['cpf'] ?? '');

$real = trim($_POST['atividades_realizadas'] ?? '');
$prev = trim($_POST['atividades_previstas'] ?? '');
$rele = trim($_POST['pontos_relevantes'] ?? '');

if(!$id || !$cpf){
  echo json_encode(['ok'=>false,'msg'=>'Parâmetros inválidos']); exit;
}

// Confere posse do registro
$stmt = $conn->prepare("SELECT id, cpf, data_registro FROM acompanhamento_atividades WHERE id=? AND cpf=?");
$stmt->bind_param("is", $id, $cpf);
$stmt->execute();
$res = $stmt->get_result();
if(!$res->num_rows){
  echo json_encode(['ok'=>false,'msg'=>'Relatório não encontrado']); exit;
}
$stmt->close();

// Confere se é o último do CPF (por data_registro)
$stmt = $conn->prepare("SELECT id, data_registro
                          FROM acompanhamento_atividades
                         WHERE cpf=?
                      ORDER BY data_registro DESC, id DESC
                         LIMIT 1");
$stmt->bind_param("s", $cpf);
$stmt->execute();
$r2 = $stmt->get_result();
if(!$r2->num_rows){ echo json_encode(['ok'=>false,'msg'=>'Sem base para edição']); exit; }
$ultimo = $r2->fetch_assoc();
$stmt->close();

if((int)$ultimo['id'] !== (int)$id){
  echo json_encode(['ok'=>false,'msg'=>'Apenas o último relatório pode ser editado']); exit;
}

$ts = $ultimo['data_registro'] ? strtotime($ultimo['data_registro']) : 0;
if(time() - $ts > 24*60*60){
  echo json_encode(['ok'=>false,'msg'=>'Prazo de 24h para edição expirado']); exit;
}

// Atualiza somente campos de texto
$stmt = $conn->prepare("
  UPDATE acompanhamento_atividades
     SET atividades_realizadas=?, atividades_previstas=?, pontos_relevantes=?
   WHERE id=? AND cpf=?
");
$stmt->bind_param("sssds", $real, $prev, $rele, $id, $cpf);
$ok = $stmt->execute();
$stmt->close();

echo json_encode(['ok'=>$ok ? true : false, 'msg'=>$ok ? 'Atualizado' : 'Falha ao atualizar']);
