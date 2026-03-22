<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include("../conecta_bd.php");

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Busca a menor e maior data do PTQA
    $sql = "SELECT MIN(DATE(dataleitura)) AS minData, MAX(DATE(dataleitura)) AS maxData FROM LEITURAPTQA";
    $stmt = $conn->query($sql);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Normaliza formato YYYY-MM-DD
    $minData = date("Y-m-d", strtotime($row['minData']));
    $maxData = date("Y-m-d", strtotime($row['maxData']));

    echo json_encode([
        "minData" => $minData,
        "maxData" => $maxData
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>