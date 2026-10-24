<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");

include("../../backend/conecta_bd.php");

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ==================================================
    // 1. RECEBE AS DATAS
    // ==================================================

    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim'] ?? $_GET['fim'] ?? null;

    if (!$dataInicio || !$dataFim) {
        http_response_code(400);

        echo json_encode([
            "error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"
        ]);

        exit;
    }

    // ==================================================
    // 2. AQI BOM (1 E 2)
    // ==================================================

    $sqlAQIBOM = "
        SELECT
            DATE(datahora) AS dataleitura,
            TIME(datahora) AS horaleitura,
            aqi
        FROM leituraptqa
        WHERE datahora >= :dataInicio
          AND datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND aqi BETWEEN 1 AND 2
        ORDER BY datahora ASC
    ";

    $stmt = $conn->prepare($sqlAQIBOM);
    $stmt->execute([
        ':dataInicio' => $dataInicio,
        ':dataFim' => $dataFim
    ]);

    $AQIBOM = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $AQIBOM[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "aqi" => (int) $row["aqi"]
        ];
    }

    // ==================================================
    // 3. AQI MÉDIO (3)
    // ==================================================

    $sqlAQIMEDIO = "
        SELECT
            DATE(datahora) AS dataleitura,
            TIME(datahora) AS horaleitura,
            aqi
        FROM leituraptqa
        WHERE datahora >= :dataInicio
          AND datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND aqi = 3
        ORDER BY datahora ASC
    ";

    $stmt = $conn->prepare($sqlAQIMEDIO);
    $stmt->execute([
        ':dataInicio' => $dataInicio,
        ':dataFim' => $dataFim
    ]);

    $AQIMEDIO = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $AQIMEDIO[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "aqi" => (int) $row["aqi"]
        ];
    }

    // ==================================================
    // 4. AQI RUIM (4 E 5)
    // ==================================================

    $sqlAQIRUIM = "
        SELECT
            DATE(datahora) AS dataleitura,
            TIME(datahora) AS horaleitura,
            aqi
        FROM leituraptqa
        WHERE datahora >= :dataInicio
          AND datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND aqi BETWEEN 4 AND 5
        ORDER BY datahora ASC
    ";

    $stmt = $conn->prepare($sqlAQIRUIM);
    $stmt->execute([
        ':dataInicio' => $dataInicio,
        ':dataFim' => $dataFim
    ]);

    $AQIRUIM = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $AQIRUIM[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "aqi" => (int) $row["aqi"]
        ];
    }

    // ==================================================
    // 5. ESTATÍSTICAS
    // ==================================================

    $sqlStats = "
        SELECT
            ROUND(AVG(aqi), 2) AS aqi_medio,

            SUM(
                CASE WHEN aqi BETWEEN 1 AND 2
                THEN 1 ELSE 0 END
            ) AS aqi_bom,

            SUM(
                CASE WHEN aqi = 3
                THEN 1 ELSE 0 END
            ) AS aqi_medio_qtd,

            SUM(
                CASE WHEN aqi BETWEEN 4 AND 5
                THEN 1 ELSE 0 END
            ) AS aqi_ruim

        FROM leituraptqa
        WHERE datahora >= :dataInicio
          AND datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
    ";

    $stmtStats = $conn->prepare($sqlStats);
    $stmtStats->execute([
        ':dataInicio' => $dataInicio,
        ':dataFim' => $dataFim
    ]);

    $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

    // ==================================================
    // 6. RESPOSTA JSON
    // ==================================================

    echo json_encode(
        [
            "series" => [
                "AQIBOM" => $AQIBOM,
                "AQIMEDIO" => $AQIMEDIO,
                "AQIRUIM" => $AQIRUIM
            ],

            "estatisticas" => [
                "aqi_medio" => $stats["aqi_medio"] !== null
                    ? (float) $stats["aqi_medio"]
                    : null,

                "aqi_bom" => (int) $stats["aqi_bom"],
                "aqi_medio_qtd" => (int) $stats["aqi_medio_qtd"],
                "aqi_ruim" => (int) $stats["aqi_ruim"]
            ]
        ],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar o banco de dados."
    ], JSON_UNESCAPED_UNICODE);
}
?>