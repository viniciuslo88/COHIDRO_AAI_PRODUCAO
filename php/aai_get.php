<?php
// Retorna JSON do relatório (somente do próprio CPF) + se pode editar (24h)
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . "/conn.php";

$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cpf = preg_replace('/\D/','', $_GET['cpf'] ?? '');

if(!$id || !$cpf){
  echo json_encode(['ok'=>false,'msg'=>'Parâmetros inválidos']); exit;
}

$sql = "SELECT id, cpf, nome, diretoria, data_inicial, data_final,
               atividades_realizadas, atividades_previstas, pontos_relevantes,
               data_registro, semana_envio
        FROM acompanhamento_atividades
        WHERE id = ? AND cpf = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $id, $cpf);
$stmt->execute();
$res = $stmt->get_result();
if(!$res->num_rows){
  echo json_encode(['ok'=>false,'msg'=>'Relatório não encontrado']); exit;
}
$rec = $res->fetch_assoc();
$stmt->close();

// Checa se é o último (por data_registro DESC, id DESC) e janela 24h
$stmt = $conn->prepare("SELECT id, data_registro
                          FROM acompanhamento_atividades
                         WHERE cpf=?
                      ORDER BY data_registro DESC, id DESC
                         LIMIT 1");
$stmt->bind_param("s", $cpf);
$stmt->execute();
$r2 = $stmt->get_result();
$pode_editar = false;
if($r2->num_rows){
  $u = $r2->fetch_assoc();
  if((int)$u['id'] === (int)$rec['id']){
    $ts = $u['data_registro'] ? strtotime($u['data_registro']) : 0;
    $pode_editar = (time() - $ts) <= 24*60*60; // 24h
  }
}
$stmt->close();

// Formatações
$rec['data_registro_br'] = $rec['data_registro'] ? date('d/m/Y H:i', strtotime($rec['data_registro'])) : null;

echo json_encode([
  'ok'=>true,
  'rec'=>$rec,
  'pode_editar'=>$pode_editar
]);
