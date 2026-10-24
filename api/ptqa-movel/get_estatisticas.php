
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

    $dataInicio  = $input['dataInicio']  ?? $_GET['dataInicio']  ?? null;
    $dataFim     = $input['dataFim']     ?? $_GET['dataFim']     ?? null;
    $localizacao = $input['localizacao'] ?? $_GET['localizacao'] ?? null;

    if (!$dataInicio || !$dataFim) {
        echo json_encode([
            "error" => "Informe dataInicio e dataFim (YYYY-MM-DD)"
        ]);
        exit;
    }

    /* =====================================================
       1. CONSULTA DAS MÉDIAS E DO MÁXIMO DE ECO2
    ===================================================== */
    $sql = "
        SELECT
            AVG(l.eco2) AS media_eco2,
            MAX(l.eco2) AS max_eco2,
            AVG(l.tvoc) AS media_tvoc,
            AVG(l.umidade) AS media_umidade,
            AVG(l.temperatura) AS media_temp
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE m.local = 'movel'
          AND l.datahora >= :inicio
          AND l.datahora < DATE_ADD(:fim, INTERVAL 1 DAY)
    ";

    $params = [
        ':inicio' => $dataInicio,
        ':fim'    => $dataFim
    ];

    // Filtra pela sala de origem do equipamento móvel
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

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    /* =====================================================
       2. TOTAL GLOBAL DE DISPOSITIVOS MÓVEIS
       Sem filtros de data ou localização
    ===================================================== */
    $stmtTotal = $conn->query("
        SELECT COUNT(*)
        FROM macptqa
        WHERE local = 'movel'
    ");

    $totalDispositivos = $stmtTotal->fetchColumn();

    /* =====================================================
       3. MONTA O RESULTADO FINAL
    ===================================================== */
    $resultado = [
        "media_eco2"         => round((float)$row['media_eco2'], 2),
        "max_eco2"           => (float)$row['max_eco2'],
        "media_tvoc"         => round((float)$row['media_tvoc'], 2),
        "media_umidade"      => round((float)$row['media_umidade'], 2),
        "media_temp"         => round((float)$row['media_temp'], 2),
        "total_dispositivos" => (int)$totalDispositivos
    ];

    echo json_encode(
        $resultado,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar os dados."
    ]);
}
?>
