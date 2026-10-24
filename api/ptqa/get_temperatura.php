<?php
header("Access-Control-Allow-Origin: *");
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

    $limite = (int)($_GET['limite'] ?? 150);

    if ($limite < 2) {
        $limite = 2;
    }

    $tipo = strtolower($_GET['tipo'] ?? 'ambos');

    if (!in_array($tipo, ['ambos', 'fixo', 'movel'])) {
        $tipo = 'ambos';
    }

    if (!$dataInicio || !$dataFim) {
        echo json_encode([
            "error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"
        ]);
        exit;
    }

    /* =====================================================
       FUNÇÃO DE AMOSTRAGEM
    ===================================================== */

    function amostrarSerie(array $series, int $limite): array
    {
        $total = count($series);

        if ($total <= $limite) {
            return $series;
        }

        $resultado = [];
        $pontosIntermediarios = $limite - 2;

        // Mantém o primeiro ponto
        $resultado[] = $series[0];

        // Distribui os pontos intermediários
        if ($pontosIntermediarios > 0) {
            $step = ($total - 1) / ($pontosIntermediarios + 1);

            for ($i = 1; $i <= $pontosIntermediarios; $i++) {
                $index = (int) round($i * $step);
                $resultado[] = $series[$index];
            }
        }

        // Mantém o último ponto
        $resultado[] = $series[$total - 1];

        return $resultado;
    }

    /* =====================================================
       FUNÇÃO DE BUSCA
    ===================================================== */

    function buscarSerie(
        PDO $conn,
        string $dataInicio,
        string $dataFim,
        string $local
    ): array {
        $sql = "
            SELECT
                DATE(l.datahora) AS dataleitura,
                TIME(l.datahora) AS horaleitura,
                l.temperatura
            FROM leituraptqa l
            INNER JOIN macptqa m
                ON m.idmacptqa = l.macptqa_idmacptqa
            WHERE l.datahora >= :dataInicio
              AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
              AND l.temperatura BETWEEN 0 AND 60
              AND m.local = :local
            ORDER BY l.datahora ASC
        ";

        $stmt = $conn->prepare($sql);

        $stmt->bindParam(':dataInicio', $dataInicio);
        $stmt->bindParam(':dataFim', $dataFim);
        $stmt->bindParam(':local', $local);

        $stmt->execute();

        $dados = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $dados[] = [
                "dataleitura" => $row["dataleitura"],
                "horaleitura" => $row["horaleitura"],
                "temperatura" => (float)$row["temperatura"]
            ];
        }

        return $dados;
    }

    /* =====================================================
       ESTATÍSTICAS
    ===================================================== */

    $whereStats = "";

    if ($tipo === "fixo") {
        $whereStats = " AND m.local = 'fixo' ";
    }

    if ($tipo === "movel") {
        $whereStats = " AND m.local = 'movel' ";
    }

    $sqlStats = "
        SELECT
            ROUND(AVG(l.temperatura), 2) AS temp_media,
            MAX(l.temperatura) AS temp_max,
            MIN(l.temperatura) AS temp_min
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND l.temperatura BETWEEN 0 AND 60
          {$whereStats}
    ";

    $stmtStats = $conn->prepare($sqlStats);

    $stmtStats->bindParam(':dataInicio', $dataInicio);
    $stmtStats->bindParam(':dataFim', $dataFim);

    $stmtStats->execute();

    $stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

    // Evita retornar valores incorretos quando não há leituras
    $estatisticas = [
        "temp_media" => $stats["temp_media"] !== null
            ? (float)$stats["temp_media"]
            : null,
        "temp_max" => $stats["temp_max"] !== null
            ? (float)$stats["temp_max"]
            : null,
        "temp_min" => $stats["temp_min"] !== null
            ? (float)$stats["temp_min"]
            : null
    ];

    /* =====================================================
       FIXO
    ===================================================== */

    if ($tipo === "fixo") {
        $series = buscarSerie(
            $conn,
            $dataInicio,
            $dataFim,
            "fixo"
        );

        $series = amostrarSerie($series, $limite);

        echo json_encode([
            "series" => $series,
            "estatisticas" => $estatisticas
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        exit;
    }

    /* =====================================================
       MÓVEL
    ===================================================== */

    if ($tipo === "movel") {
        $series = buscarSerie(
            $conn,
            $dataInicio,
            $dataFim,
            "movel"
        );

        $series = amostrarSerie($series, $limite);

        echo json_encode([
            "series" => $series,
            "estatisticas" => $estatisticas
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        exit;
    }

    /* =====================================================
       AMBOS
    ===================================================== */

    $seriesFixo = buscarSerie(
        $conn,
        $dataInicio,
        $dataFim,
        "fixo"
    );

    $seriesMovel = buscarSerie(
        $conn,
        $dataInicio,
        $dataFim,
        "movel"
    );

    $seriesFixo = amostrarSerie($seriesFixo, $limite);
    $seriesMovel = amostrarSerie($seriesMovel, $limite);

    echo json_encode([
        "seriesFixo" => $seriesFixo,
        "seriesMovel" => $seriesMovel,
        "estatisticas" => $estatisticas
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode([
        "error" => "Erro ao consultar as leituras de temperatura."
    ]);
}
?>