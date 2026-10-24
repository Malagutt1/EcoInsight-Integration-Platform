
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

    // Captura unificada via GET ou payload JSON (POST)
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $dataInicio  = $input['dataInicio']  ?? $_GET['dataInicio']  ?? $_GET['inicio'] ?? null;
    $dataFim     = $input['dataFim']     ?? $_GET['dataFim']     ?? $_GET['fim']    ?? null;
    $localizacao = $input['localizacao'] ?? $_GET['localizacao'] ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode([
            "error" => "Informe dataInicio e dataFim"
        ]);
        exit;
    }

    /* =====================================================
       MÉDIA DE TVOC AGRUPADA POR AQI
       Exclusivo para dispositivos móveis
    ===================================================== */
    $sql = "
        SELECT
            l.aqi,
            ROUND(AVG(l.tvoc), 2) AS tvoc_medio
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND l.aqi BETWEEN 1 AND 5
          AND m.local = 'movel'
    ";

    $params = [
        ':dataInicio' => $dataInicio,
        ':dataFim'    => $dataFim
    ];

    // Filtra pela sala de origem do equipamento móvel, se informada
    if (!empty($localizacao)) {
        $sql .= "
            AND l.macptqa_idmacptqa IN (
                SELECT macptqaptqa_idmacptqa
                FROM origem o
                JOIN localidade loc
                    ON o.localidade_idlocalidade = loc.idlocalidade
                WHERE loc.nome LIKE :loc
            )
        ";

        $params[':loc'] = "%$localizacao%";
    }

    $sql .= "
        GROUP BY l.aqi
        ORDER BY l.aqi ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "aqi"        => (int)$row["aqi"],
            "tvoc_medio" => (float)$row["tvoc_medio"]
        ];
    }

    // Retorno padronizado para o frontend
    echo json_encode([
        "series" => $series
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar os dados."
    ]);
}
?>