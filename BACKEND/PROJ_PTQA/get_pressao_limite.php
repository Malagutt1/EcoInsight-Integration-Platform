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

    $sql = "SELECT dataleitura, horaleitura, pressao
            FROM LEITURAPTQA
            WHERE dataleitura BETWEEN :dataInicio AND :dataFim
              AND pressao < 1000
            ORDER BY pressao ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);
    $stmt->execute();

    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "pressao"     => (float)$row["pressao"]
        ];
    }

    echo json_encode(["series" => $series], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
