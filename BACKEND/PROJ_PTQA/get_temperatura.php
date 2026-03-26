<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");

include '../conecta_bd.php';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"]);
        exit;
    }

    /* ================================
       1) BUSCA OS DADOS PARA O GRÁFICO
       ================================ */
    $sqlSeries = 'SELECT 
                    dataleitura,
                    horaleitura,
                    temperatura
                  FROM LEITURAPTQA
                  WHERE dataleitura BETWEEN :dataInicio AND :dataFim
                  AND temperatura BETWEEN 0 AND 60
                  ORDER BY dataleitura ASC, horaleitura ASC';

    $stmt = $conn->prepare($sqlSeries);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);
    $stmt->execute();

    $series = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "temperatura" => (float)$row["temperatura"]
        ];
    }

    /* ================================
       2) BUSCA AS ESTATÍSTICAS
       ================================ */
    $sqlStats = 'SELECT 
                    ROUND(AVG(temperatura),2) AS temp_media,
                    MAX(temperatura) AS temp_max,
                    MIN(temperatura) AS temp_min
                 FROM LEITURAPTQA
                 WHERE dataleitura BETWEEN :dataInicio AND :dataFim
                 AND temperatura BETWEEN 0 AND 60;';

    $stmtStats = $conn->prepare($sqlStats);
    $stmtStats->bindParam(':dataInicio', $dataInicio);
    $stmtStats->bindParam(':dataFim', $dataFim);
    $stmtStats->execute();

    $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "series" => $series,
        "estatisticas" => [
            "temp_media" => (float)$stats["temp_media"],
            "temp_max"   => (float)$stats["temp_max"],
            "temp_min"   => (float)$stats["temp_min"]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}

/* const { series, estatisticas } = response.data;

console.log(estatisticas.temp_max);
console.log(estatisticas.temp_min);
console.log(estatisticas.temp_media);

// series para o APEX
const temperaturas = series.map(item => item.temperatura);
 */
?>


