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

    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim'] ?? $_GET['fim'] ?? null;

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

    // Consulta da média de TVOC por categoria AQI
    $sql = "
        SELECT
            l.aqi,
            m.local,
            ROUND(AVG(l.tvoc), 2) AS tvoc_medio
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND l.aqi BETWEEN 1 AND 5
          {$whereTipo}
        GROUP BY
            l.aqi,
            m.local
        ORDER BY
            l.aqi ASC
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);

    $stmt->execute();

    $series = [];
    $seriesFixo = [];
    $seriesMovel = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $registro = [
            "aqi" => (int)$row["aqi"],
            "tvoc_medio" => $row["tvoc_medio"] !== null
                ? (float)$row["tvoc_medio"]
                : null
        ];

        if ($tipo === "ambos") {
            if ($row["local"] === "fixo") {
                $seriesFixo[] = $registro;
            }

            if ($row["local"] === "movel") {
                $seriesMovel[] = $registro;
            }
        } else {
            $series[] = $registro;
        }
    }

    // Mantém o formato de resposta esperado pelo frontend
    if ($tipo === "ambos") {
        echo json_encode([
            "seriesFixo" => $seriesFixo,
            "seriesMovel" => $seriesMovel
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        echo json_encode([
            "series" => $series
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

} catch (PDOException $e) {
    echo json_encode([
        "error" => "Erro ao consultar as médias de TVOC."
    ]);
}
?>