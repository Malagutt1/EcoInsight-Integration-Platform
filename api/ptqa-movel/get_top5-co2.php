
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
        echo json_encode([
            "error" => "Informe dataInicio e dataFim"
        ]);
        exit;
    }

    /* =====================================================
       SQL RANKING: Média de eCO2 por sala do equipamento móvel
    ===================================================== */
    $sql = "
        SELECT
            loc.nome AS sala,
            ROUND(AVG(l.eco2), 0) AS co2_medio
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
        ORDER BY co2_medio DESC
        LIMIT 5
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':dataInicio' => $dataInicio,
        ':dataFim'    => $dataFim
    ]);

    $ranking = [];
    $posicao = 1;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $ranking[] = [
            "posicao"   => $posicao++,
            "sala"      => $row["sala"],
            "co2_medio" => (float)$row["co2_medio"]
        ];
    }

    echo json_encode([
        "ranking" => $ranking
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar os dados."
    ]);
}
?>
