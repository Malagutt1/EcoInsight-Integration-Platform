<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include '../conecta_bd.php';

try {
    // Conexão
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Parâmetros obrigatórios
    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"]);
        exit;
    }

    /* ===============================================
       BUSCAR ESTATISTICAS — max, média
    =============================================== */
    $sqlStats = 'SELECT 
                    ROUND(AVG(eco2), 2) AS eco2_media_geral,
                    MAX(eco2) AS eco2_max
                 FROM LEITURAPTQA
                 WHERE dataleitura BETWEEN :dataInicio AND :dataFim';

    $stmt = $conn->prepare($sqlStats);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim',    $dataFim);
    $stmt->execute();

    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // INSERIR AS ESTATISTICAS DENTRO DE SERIES
    $series = [
        "eco2_media_geral" => isset($stats["eco2_media_geral"]) ? (float)$stats["eco2_media_geral"] : 0,
        "eco2_max"         => isset($stats["eco2_max"]) ? (float)$stats["eco2_max"] : 0
    ];

    echo json_encode(
        [
            "series" => $series
        ],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}

/*
const { series } = res.data;

console.log(series.eco2_media_geral);
console.log(series.eco2_max);
*/
?>