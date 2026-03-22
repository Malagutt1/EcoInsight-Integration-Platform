<?php
// Cabeçalhos CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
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

    // Consulta TVOC por AQI
    $sql = 'SELECT 
                aqi,
                ROUND(AVG(tvoc), 2) AS tvoc_medio
            FROM LEITURAPTQA
            WHERE dataleitura BETWEEN :dataInicio AND :dataFim
            GROUP BY aqi
            ORDER BY aqi ASC';

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim',    $dataFim);
    $stmt->execute();

    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "aqi"        => isset($row["aqi"]) ? (int)$row["aqi"] : null,
            "tvoc_medio" => isset($row["tvoc_medio"]) ? (float)$row["tvoc_medio"] : null
        ];
    }

    echo json_encode(
        ["series" => $series],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
