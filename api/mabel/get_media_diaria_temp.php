<?php
// Definindo os cabeçalhos CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include("../../backend/conecta_bd.php");

try {
  $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Pega as datas do GET
  $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
  $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;

  if (!$dataInicio || !$dataFim) {
    echo json_encode(["error" => "Informe 'dataInicio' e 'dataFim' (ex: Data inicial: 2024-12-13 && Data final: 2025-08-07)"]);
    exit;
  }

  // Consulta: média diária de temperatura interna e externa
  $sql = 'SELECT 
            DATE(dataInclusao) AS data,
            ROUND(AVG(ti), 2) AS media_ti,
            ROUND(AVG(te), 2) AS media_te
          FROM leituramabel
          WHERE DATE(dataInclusao) BETWEEN :dataInicio AND :dataFim
          GROUP BY DATE(dataInclusao)
          ORDER BY DATE(dataInclusao) ASC';

  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':dataInicio', $dataInicio);
  $stmt->bindParam(':dataFim', $dataFim);
  $stmt->execute();

  $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

  if (empty($dados)) {
    echo json_encode(["mensagem" => "Nenhum dado encontrado no período especificado."]);
    exit;
  }

  echo json_encode([
    "periodo" => [
      "inicio" => $dataInicio,
      "fim" => $dataFim
    ],
    "medias_diarias" => $dados
  ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch(PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
