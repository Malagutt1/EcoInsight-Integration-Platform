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
       FUNÇÃO DE AMOSTRAGEM BASEADA NO TEMPO
    ===================================================== */

    function amostrarSerie(array $series, int $limite): array
    {
        $total = count($series);

        if ($total <= $limite) {
            return $series;
        }

        $tsInicio = strtotime(
            $series[0]['dataleitura'] . ' ' . $series[0]['horaleitura']
        );

        $tsFim = strtotime(
            $series[$total - 1]['dataleitura'] . ' ' . $series[$total - 1]['horaleitura']
        );

        if ($tsFim <= $tsInicio) {
            return array_slice($series, 0, $limite);
        }

        $resultado = [$series[0]];

        $intervalo = ($tsFim - $tsInicio) / ($limite - 1);
        $idx = 1;

        for ($i = 1; $i < $limite - 1; $i++) {
            $alvoTs = $tsInicio + ($i * $intervalo);
            $melhorItem = null;
            $melhorDist = PHP_INT_MAX;

            while ($idx < $total - 1) {
                $tsAtual = strtotime(
                    $series[$idx]['dataleitura'] . ' ' . $series[$idx]['horaleitura']
                );

                $dist = abs($tsAtual - $alvoTs);

                if ($dist < $melhorDist) {
                    $melhorDist = $dist;
                    $melhorItem = $series[$idx];
                }

                if ($tsAtual >= $alvoTs) {
                    break;
                }

                $idx++;
            }

            if ($melhorItem !== null && end($resultado) !== $melhorItem) {
                $resultado[] = $melhorItem;
            }
        }

        $ultimo = $series[$total - 1];

        if (end($resultado) !== $ultimo) {
            $resultado[] = $ultimo;
        }

        return $resultado;
    }

    /* =====================================================
       FUNÇÃO DE BUSCA DOS DADOS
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
                CASE
                    WHEN l.tvoc > 5000 THEN 5000
                    ELSE l.tvoc
                END AS tvoc
            FROM leituraptqa l
            INNER JOIN macptqa m
                ON m.idmacptqa = l.macptqa_idmacptqa
            WHERE l.datahora >= :dataInicio
              AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
              AND l.tvoc >= 0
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
                "tvoc"        => (float)$row["tvoc"]
            ];
        }

        return $dados;
    }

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
            "series" => $series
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
            "series" => $series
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
        "seriesMovel" => $seriesMovel
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    echo json_encode([
        "error" => "Erro ao consultar as leituras de TVOC."
    ]);
}
?>