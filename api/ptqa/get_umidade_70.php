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
            "error" => "Informe dataInicio e dataFim"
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
            $melhorDist = PHP_INT_MAX;
            $melhorItem = null;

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
       FILTRO POR TIPO DE EQUIPAMENTO
    ===================================================== */

    $whereTipo = "";

    if ($tipo === "fixo") {
        $whereTipo = " AND m.local = 'fixo' ";
    }

    if ($tipo === "movel") {
        $whereTipo = " AND m.local = 'movel' ";
    }

    /* =====================================================
       CONSULTA DAS LEITURAS DE UMIDADE
    ===================================================== */

    $sqlSeries = "
        SELECT
            DATE(l.datahora) AS dataleitura,
            TIME(l.datahora) AS horaleitura,

            CASE
                WHEN l.umidade > 100 THEN 100
                WHEN l.umidade < 0 THEN 0
                ELSE l.umidade
            END AS umidade,

            m.local

        FROM leituraptqa l

        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa

        WHERE l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)

          AND (
                CASE
                    WHEN l.umidade > 100 THEN 100
                    WHEN l.umidade < 0 THEN 0
                    ELSE l.umidade
                END
              ) > 75

          {$whereTipo}

        ORDER BY l.datahora ASC
    ";

    $stmt = $conn->prepare($sqlSeries);

    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);

    $stmt->execute();

    $seriesFixo = [];
    $seriesMovel = [];
    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $registro = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "umidade"     => (float)$row["umidade"]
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

    /* =====================================================
       RESPOSTA DA API
    ===================================================== */

    if ($tipo === "ambos") {
        $seriesFixo = amostrarSerie($seriesFixo, $limite);
        $seriesMovel = amostrarSerie($seriesMovel, $limite);

        echo json_encode([
            "seriesFixo" => $seriesFixo,
            "seriesMovel" => $seriesMovel
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    } else {
        $series = amostrarSerie($series, $limite);

        echo json_encode([
            "series" => $series
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

} catch (PDOException $e) {
    echo json_encode([
        "error" => "Erro ao consultar as leituras de umidade."
    ]);
}
?>