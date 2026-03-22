<?php
// Cabeçalhos CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include '../conecta_bd.php';

try {
    // Conexão
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Aceita dataInicio/dataFim
    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"]);
        exit;
    }

    // Consulta principal
    $sql = 'SELECT 
            dataleitura,
            horaleitura,
            pressao,
            temperatura,
            eco2,
            tvoc,
            umidade,
            aqi
        FROM LEITURAPTQA
        WHERE dataleitura BETWEEN :dataInicio AND :dataFim
        ORDER BY dataleitura ASC, horaleitura ASC';

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim',    $dataFim);
    $stmt->execute();

    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "dataleitura"  => $row["dataleitura"],
            "horaleitura"  => $row["horaleitura"],

            "pressao"      => isset($row["pressao"]) ? (float)$row["pressao"] : null,
            "temperatura"  => isset($row["temperatura"]) ? (float)$row["temperatura"] : null,
            "eco2"         => isset($row["eco2"]) ? (float)$row["eco2"] : null,
            "tvoc"         => isset($row["tvoc"]) ? (float)$row["tvoc"] : null,
            "umidade"      => isset($row["umidade"]) ? (float)$row["umidade"] : null,
            "aqi"          => isset($row["aqi"]) ? (int)$row["aqi"] : null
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
