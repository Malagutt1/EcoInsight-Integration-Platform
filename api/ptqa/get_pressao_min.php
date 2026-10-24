<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include("../../backend/conecta_bd.php");

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $dataInicio = $_GET['dataInicio'] ?? null;
    $dataFim    = $_GET['dataFim'] ?? null;

    $tipo = strtolower($_GET['tipo'] ?? 'ambos');

    if (!in_array($tipo, ['ambos', 'fixo', 'movel'])) {
        $tipo = 'ambos';
    }

    if (!$dataInicio || !$dataFim) {
        echo json_encode([
            "error" => "Informe dataInicio e dataFim"
        ]);
        exit;
    }

    // Filtro por tipo de equipamento
    $whereTipo = "";

    if ($tipo === "fixo") {
        $whereTipo = " AND m.local = 'fixo' ";
    }

    if ($tipo === "movel") {
        $whereTipo = " AND m.local = 'movel' ";
    }

    // Consulta da pressão mínima
    $sql = "
        SELECT
            ROUND(MIN(l.pressao), 2) AS pressao_min
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND l.pressao IS NOT NULL
          AND l.pressao <> 0
          {$whereTipo}
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bindParam(":dataInicio", $dataInicio);
    $stmt->bindParam(":dataFim", $dataFim);

    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "pressao_min" => isset($result["pressao_min"])
            ? (float)$result["pressao_min"]
            : null
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        "error" => "Erro ao consultar a pressão mínima."
    ]);
}
?>