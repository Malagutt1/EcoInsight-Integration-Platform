<?php
// Temperatura externa -> te
// Definindo os cabeçalhos CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include '../conecta_bd.php';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Aceita inicio/fim do JS ou dataInicio/dataFim
    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"]);
        exit;
    }

    // Consulta média diária de TE
        $sql = 'SELECT 
                dataInclusao, 
                horaInclusao,
                te
            FROM LEITURAMABEL
            WHERE dataInclusao BETWEEN :dataInicio AND :dataFim
            ORDER BY dataInclusao ASC, horaInclusao ASC';

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);
    $stmt->execute();

    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

        $series[] = [
            "dataInclusao" => $row["dataInclusao"],
            "horaInclusao" => $row["horaInclusao"],
            "te" => isset($row["te"]) ? (float)$row["te"] : null
        ];
    }

    echo json_encode(["series" => $series], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
