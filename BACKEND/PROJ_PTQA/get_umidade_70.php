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

    $sql = "SELECT dataleitura, horaleitura, 
            CASE 
                WHEN umidade > 100 THEN 100
                WHEN umidade < 0 THEN 0
                ELSE umidade
                END AS umidade
            FROM LEITURAPTQA
            WHERE dataleitura BETWEEN :dataInicio AND :dataFim
                AND umidade > 70
            ORDER BY umidade DESC;";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);
    $stmt->execute();

    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "umidade"     => (float)$row["umidade"]
        ];
    }

    echo json_encode(["series" => $series], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
