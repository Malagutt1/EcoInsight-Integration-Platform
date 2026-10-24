<?php
// Humidade interna da colmeia -> hi
// Definindo os cabeçalhos CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include("../../backend/conecta_bd.php");

try {
  // Conexão com o banco
  $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  // Aceita inicio/fim do JS ou dataInicio/dataFim
  $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
  $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;
  $limite     = (int)($_GET['limite'] ?? 150);

  // 🔥 Valida limite mínimo de 2
  if ($limite < 2) {
    $limite = 2;
  }

  if (!$dataInicio || !$dataFim) {
    echo json_encode(["error" => "Informe 'dataInicio' e 'dataFim' (ex: Data inicial: 2024-12-13 && Data final: 2025-08-07)"]);
    exit;
  }

  // 🔥 Busca TODAS as leituras primeiro (sem LIMIT)
  $sql = 'SELECT dataInclusao, horaInclusao, hi
          FROM leituramabel
          WHERE DATE(dataInclusao) BETWEEN :dataInicio AND :dataFim
          ORDER BY dataInclusao ASC';

  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':dataInicio', $dataInicio, PDO::PARAM_STR);
  $stmt->bindParam(':dataFim', $dataFim, PDO::PARAM_STR);
  $stmt->execute();

  $allRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  if (count($allRows) === 0) {
    echo json_encode(["series" => []]);
    exit;
  }

  // 🔥 Se tem menos leituras que o limite, retorna todas
  if (count($allRows) <= $limite) {
    $result = array_map(fn($row) => [
      "dataInclusao" => $row["dataInclusao"],
      "horaInclusao" => $row["horaInclusao"],
      "hi" => isset($row["hi"]) ? (float)$row["hi"] : null
    ], $allRows);
  } else {
    // 🔥 Distribui uniformemente: sempre primeira e última
    $totalRows = count($allRows);
    $indices = [];
    
    // Sempre inclui primeiro e último
    $indices[] = 0;
    $indices[] = $totalRows - 1;
    
    // Calcula o intervalo entre os pontos
    $intervalo = ($totalRows - 1) / ($limite - 1);
    
    // Gera os índices distribuídos uniformemente
    for ($i = 1; $i < $limite - 1; $i++) {
      $indices[] = round($i * $intervalo);
    }
    
    // Remove duplicatas e ordena
    $indices = array_unique($indices);
    sort($indices);
    
    // Pega as leituras nos índices calculados
    $result = [];
    foreach ($indices as $idx) {
      $row = $allRows[$idx];
      $result[] = [
        "dataInclusao" => $row["dataInclusao"],
        "horaInclusao" => $row["horaInclusao"],
        "hi" => isset($row["hi"]) ? (float)$row["hi"] : null
      ];
    }
  }

  // Retorna o JSON formatado
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(["series" => $result], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch(PDOException $e) {
  echo json_encode(["error" => $e->getMessage()]);
}
?>
