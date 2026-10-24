<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include("../../backend/conecta_bd.php");

try {
  $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
  $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null; null;

  if (!$dataInicio || !$dataFim) {
    echo json_encode(["error" => "Informe 'dataInicio' e 'dataFim' (formato: YYYY-MM-DD)"]);
    exit;
  }

  // Extrai o dia da data de início (ex: 07 de 2025-02-07)
  $diaFixo = date('d', strtotime($dataInicio));

  // Consulta: médias mensais, sempre fixando o dia do mês igual ao da dataInicio
  $sql = "SELECT 
            DATE_FORMAT(dataInclusao, CONCAT('%Y-%m-', :diaFixo)) AS data,
            ROUND(AVG(ti), 2) AS media_ti,
            ROUND(AVG(te), 2) AS media_te,
            ROUND(AVG(hi), 2) AS media_hi,
            ROUND(AVG(he), 2) AS media_he
          FROM leituramabel
          WHERE DATE(dataInclusao) BETWEEN :dataInicio AND :dataFim
          GROUP BY YEAR(dataInclusao), MONTH(dataInclusao)
          ORDER BY data ASC";

  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':dataInicio', $dataInicio);
  $stmt->bindParam(':dataFim', $dataFim);
  $stmt->bindParam(':diaFixo', $diaFixo);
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
    "dia_base" => $diaFixo,
    "medias_mensais" => $dados
  ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch(PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
