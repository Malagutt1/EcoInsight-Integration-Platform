<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include("../../backend/conecta_bd.php");

try {
    // ==================================================
    // 1. CONEXÃO COM O BANCO
    // ==================================================

    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ==================================================
    // 2. PARÂMETROS
    // ==================================================

    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim = $_GET['dataFim'] ?? $_GET['fim'] ?? null;
    $tipo = strtolower($_GET['tipo'] ?? 'ambos');

    if (!in_array($tipo, ['ambos', 'fixo', 'movel'], true)) {
        $tipo = 'ambos';
    }

    if (!$dataInicio || !$dataFim) {
        http_response_code(400);

        echo json_encode([
            "error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"
        ]);

        exit;
    }

    // ==================================================
    // 3. FILTRO DE EQUIPAMENTO
    // ==================================================

    $whereStats = "";

    if ($tipo === "fixo") {
        $whereStats = " AND m.local = 'fixo' ";
    } elseif ($tipo === "movel") {
        $whereStats = " AND m.local = 'movel' ";
    }

    // ==================================================
    // 4. CONSULTA DAS ESTATÍSTICAS
    // ==================================================

    $sqlStats = "
        SELECT
            ROUND(AVG(l.eco2), 2) AS eco2_media_geral,
            MAX(l.eco2) AS eco2_max

        FROM leituraptqa l

        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa

        WHERE l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          {$whereStats}
    ";

    $stmt = $conn->prepare($sqlStats);

    $stmt->execute([
        ':dataInicio' => $dataInicio,
        ':dataFim' => $dataFim
    ]);

    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // ==================================================
    // 5. ORGANIZA A RESPOSTA
    // ==================================================

    $series = [
        "eco2_media_geral" => $stats["eco2_media_geral"] !== null
            ? (float) $stats["eco2_media_geral"]
            : 0,

        "eco2_max" => $stats["eco2_max"] !== null
            ? (float) $stats["eco2_max"]
            : 0
    ];

    // ==================================================
    // 6. RETORNA O JSON
    // ==================================================

    echo json_encode(
        [
            "series" => $series
        ],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar as estatísticas."
    ], JSON_UNESCAPED_UNICODE);
}
?>