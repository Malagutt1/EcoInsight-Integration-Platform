
<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') exit;

include("../../backend/conecta_bd.php");

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $dataInicio = $input['dataInicio'] ?? $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $input['dataFim']    ?? $_GET['dataFim']    ?? $_GET['fim']    ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim"]);
        exit;
    }

    /* =====================================================
       SQL: Conta as leituras do equipamento móvel por sala
    ===================================================== */
    $sql = "
        SELECT
            loc.nome AS sala,
            COUNT(l.idleituraptqa) AS total_leituras
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        INNER JOIN origem o
            ON l.macptqa_idmacptqa = o.macptqaptqa_idmacptqa
        INNER JOIN localidade loc
            ON o.localidade_idlocalidade = loc.idlocalidade
        WHERE l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND m.local = 'movel'
        GROUP BY loc.idlocalidade, loc.nome
        ORDER BY total_leituras DESC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':dataInicio' => $dataInicio,
        ':dataFim'    => $dataFim
    ]);

    $locais = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $locais[] = [
            "sala"  => $row["sala"],
            "total" => (int)$row["total_leituras"]
        ];
    }

    echo json_encode([
        "locais" => $locais
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar os dados."
    ]);
}
?>
