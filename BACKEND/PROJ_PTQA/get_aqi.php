<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");

include '../conecta_bd.php';

try {
    // Conexão PDO
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Parâmetros obrigatórios
    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"]);
        exit;
    }

    // --- 1) AQIRUIM — Sql para BAIXA QUALIDADE (AQI>=4) ---
    $sqlAQIRUIM = 'SELECT dataleitura, horaleitura, aqi
                   FROM LEITURAPTQA
                   WHERE dataleitura BETWEEN :dataInicio AND :dataFim 
                   AND aqi >= 4
                   ORDER BY dataleitura ASC, horaleitura ASC';

    $stmt = $conn->prepare($sqlAQIRUIM);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim',    $dataFim);
    $stmt->execute();

    $AQIRUIM = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $AQIRUIM[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "aqi"         => (int)$row["aqi"]
        ];
    }

    // --- 2) AQIBOM — QUALIDADE (AQI = 1) ---
    $sqlAQIBOM = 'SELECT dataleitura, horaleitura, aqi
                  FROM LEITURAPTQA
                  WHERE dataleitura BETWEEN :dataInicio AND :dataFim
                  AND aqi = 1
                  ORDER BY dataleitura ASC, horaleitura ASC';

    $stmt = $conn->prepare($sqlAQIBOM);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim',    $dataFim);
    $stmt->execute();

    $AQIBOM = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $AQIBOM[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "aqi"         => (int)$row["aqi"]
        ];
    }

    /* ==========================================
       2) ESTATISTICAS
    =========================================== */
    $sqlStats = 'SELECT 
                    ROUND(AVG(aqi), 2) AS aqi_medio,
                    SUM(CASE WHEN aqi = 1 THEN 1 ELSE 0 END) AS aqi_otimo,
                    SUM(CASE WHEN aqi >= 4 THEN 1 ELSE 0 END) AS aqi_ruim
                 FROM LEITURAPTQA
                 WHERE dataleitura BETWEEN :dataInicio AND :dataFim';

    $stmtStats = $conn->prepare($sqlStats);
    $stmtStats->bindParam(':dataInicio', $dataInicio);
    $stmtStats->bindParam(':dataFim',    $dataFim);
    $stmtStats->execute();

    $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
    $series = [
        "AQIRUIM" => $AQIRUIM,
        "AQIBOM" => $AQIBOM
    ];

    // Saída JSON Final
    echo json_encode(
        [
            "series" => $series,
            "estatisticas" => [
                "aqi_medio" => (float)$stats["aqi_medio"],
                "aqi_otimo" => (int)$stats["aqi_otimo"],
                "aqi_ruim"  => (int)$stats["aqi_ruim"]
            ]
        ],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (PDOException $e) {
    // Em caso de erro de conexão ou SQL
    http_response_code(500); // Internal Server Error
    echo json_encode(["error" => "Erro no banco de dados: " . $e->getMessage()]);
}
?>
