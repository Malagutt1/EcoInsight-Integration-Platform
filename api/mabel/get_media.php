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
    echo json_encode([
      "error" => "Informe 'dataInicio' e 'dataFim' (ex: Data inicial: 2024-12-13 && Data final: 2025-08-07)"
    ]);
    exit;
  }

  // Consulta de médias e extremos no intervalo
  $sql = 'SELECT 
            ROUND(AVG(ti), 2) AS media_ti,      -- Temperatura interna média (ninho)
            ROUND(AVG(te), 2) AS media_te,      -- Temperatura externa média
            ROUND(AVG(hi), 2) AS media_hi,      -- Umidade interna média
            ROUND(AVG(he), 2) AS media_he,      -- Umidade externa média
            ROUND(MAX(ninho), 2) AS max_ti,        -- Temperatura máxima do ninho
            ROUND(MIN(ninho), 2) AS min_ti         -- Temperatura mínima do ninho
          FROM leituramabel
          WHERE DATE(dataInclusao) BETWEEN :dataInicio AND :dataFim';

  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':dataInicio', $dataInicio);
  $stmt->bindParam(':dataFim', $dataFim);
  $stmt->execute();
  $dados = $stmt->fetch(PDO::FETCH_ASSOC);

  // Calcula diferença média entre temperaturas (TE - TI)
  $dados["dif_temp_media"] = round(($dados["media_ti"] - $dados["media_te"]), 2);

  // Retorna no formato solicitado
  echo json_encode([
    "periodo" => [
      "inicio" => $dataInicio,
      "fim" => $dataFim
    ],
    "medias" => [
      "temp_interna" => (float)$dados["media_ti"],
      "temp_externa" => (float)$dados["media_te"],
      "umid_interna" => (float)$dados["media_hi"],
      "umid_externa" => (float)$dados["media_he"],
      "dif_temp_media" => (float)$dados["dif_temp_media"]
    ],
    "ninho" => [
      "temp_maxima_ninho" => (float)$dados["max_ti"],
      "temp_minima_ninho" => (float)$dados["min_ti"]
    ]
  ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch(PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
