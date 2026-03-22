<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include '../conecta_bd.php';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $dataInicio = $_GET['dataInicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim"]);
        exit;
    }

    // Apenas pressão mínima
    $sql = "SELECT 
    ROUND(MIN(pressao), 2) AS pressao_min
FROM LEITURAPTQA
WHERE dataleitura BETWEEN :dataInicio AND :dataFim
  AND pressao IS NOT NULL
  AND pressao <> 0";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":dataInicio", $dataInicio);
    $stmt->bindParam(":dataFim",    $dataFim);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "pressao_min" => isset($result["pressao_min"]) ? (float)$result["pressao_min"] : null
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
