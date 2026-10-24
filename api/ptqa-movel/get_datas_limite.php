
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

    // Busca a primeira e a última data das leituras do equipamento móvel
    $sql = "
        SELECT
            MIN(DATE(l.datahora)) AS minData,
            MAX(DATE(l.datahora)) AS maxData
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON l.macptqa_idmacptqa = m.idmacptqa
        WHERE m.local = 'movel'
    ";

    $stmt = $conn->query($sql);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Normaliza o formato para YYYY-MM-DD
    if ($row['minData'] && $row['maxData']) {
        $minData = date("Y-m-d", strtotime($row['minData']));
        $maxData = date("Y-m-d", strtotime($row['maxData']));
    } else {
        $minData = date("Y-m-d");
        $maxData = date("Y-m-d");
    }

    echo json_encode([
        "minData" => $minData,
        "maxData" => $maxData
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro no banco de dados."
    ]);
}
?>
