<?php
// Cabeçalhos CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include '../conecta_bd.php';
const DATA_MINIMA = '2025-03-26'; // Definir a data mínima de início da coleta

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Recebe somente dataInicio
    $dataInicio = $_GET['dataInicio'] ?? null;

    if (!$dataInicio) {
        echo json_encode(["error" => "Informe dataInicio no formato YYYY-MM-DD"]);
        exit;
    }

    if (strtotime($dataInicio) < strtotime(DATA_MINIMA)) {
        // Se a data for anterior ao início da coleta, força o uso da DATA_MINIMA.
        $dataInicio = DATA_MINIMA;
    }
    $mesInicio = date("Y-m-01", strtotime($dataInicio));   // Primeiro dia do mês
    $mesFim    = date("Y-m-t", strtotime($dataInicio));    // Último dia do mês

    // Consulta TOP 5 médias de CO₂ para o mês do dataInicio
    $sql = 'SELECT 
                dataleitura, 
                ROUND(AVG(eco2), 2) AS media_eco2
            FROM LEITURAPTQA
            WHERE dataleitura BETWEEN :mesInicio AND :mesFim
            GROUP BY dataleitura
            ORDER BY media_eco2 DESC
            LIMIT 5';

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':mesInicio', $mesInicio);
    $stmt->bindParam(':mesFim',    $mesFim);
    $stmt->execute();

    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "dataleitura" => $row["dataleitura"],
            "media_eco2"  => (float)$row["media_eco2"]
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
