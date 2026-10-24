<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include("../../backend/conecta_bd.php");

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Busca a menor e a maior data do PTQA
    // DATE() remove a parte do horário
    $sql = "
        SELECT
            DATE(MIN(datahora)) AS minData,
            DATE(MAX(datahora)) AS maxData
        FROM leituraptqa
    ";

    $stmt = $conn->query($sql);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "minData" => $row['minData'],
        "maxData" => $row['maxData']
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar as datas."
    ], JSON_UNESCAPED_UNICODE);
}
?>