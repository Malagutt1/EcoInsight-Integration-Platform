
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

    // Captura dados via GET ou JSON (POST)
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $dataInicio  = $input['dataInicio']  ?? $_GET['dataInicio']  ?? null;
    $dataFim     = $input['dataFim']     ?? $_GET['dataFim']     ?? null;
    $localizacao = $input['localizacao'] ?? $_GET['localizacao'] ?? null;
    $limite      = (int)($input['limite'] ?? $_GET['limite'] ?? 150);

    if ($limite < 2) {
        $limite = 2;
    }

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe dataInicio e dataFim"]);
        exit;
    }

    /* =====================================================
        FUNÇÃO DE AMOSTRAGEM BASEADA NO TEMPO (LINEAR)
       ===================================================== */
    function amostrarSerie($series, $limite)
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

        $resultado = [];
        $resultado[] = $series[0];

        $intervalo = ($tsFim - $tsInicio) / ($limite - 1);
        $alvoTs = $tsInicio + $intervalo;

        $idx = 1;

        for ($i = 1; $i < $limite - 1; $i++) {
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

            if ($melhorItem && end($resultado) !== $melhorItem) {
                $resultado[] = $melhorItem;
            }

            $alvoTs += $intervalo;
        }

        // Garante a inclusão do último ponto
        $ultimo = $series[$total - 1];

        if (end($resultado) !== $ultimo) {
            $resultado[] = $ultimo;
        }

        return $resultado;
    }

    /* =====================================================
        QUERY PRINCIPAL: EXCLUSIVO PARA 'MOVEL'
       ===================================================== */
    $sqlSeries = "
        SELECT
            DATE(l.datahora) AS dataleitura,
            TIME(l.datahora) AS horaleitura,
            l.aqi
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE m.local = 'movel'
          AND l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
    ";

    $params = [
        ':dataInicio' => $dataInicio,
        ':dataFim'    => $dataFim
    ];

    // Aplica o filtro por sala de origem do equipamento móvel
    if (!empty($localizacao)) {
        $sqlSeries .= "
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

    // Ordenação cronológica para a amostragem funcionar corretamente
    $sqlSeries .= "
        ORDER BY l.datahora ASC
    ";

    $stmt = $conn->prepare($sqlSeries);
    $stmt->execute($params);

    $dadosBrutos = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $dadosBrutos[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "aqi"         => (int)$row["aqi"]
        ];
    }

    // Reduz o volume de pontos respeitando o limite temporal
    $seriesAmostrada = amostrarSerie($dadosBrutos, $limite);

    /* =====================================================
        ESTATÍSTICAS DA AMOSTRA FILTRADA
       ===================================================== */
    $totalPontos = count($seriesAmostrada);

    $somaAqi = 0;
    $aqiBom = 0;
    $aqiMedio = 0;
    $aqiRuim = 0;

    foreach ($seriesAmostrada as $item) {
        $v = $item['aqi'];

        $somaAqi += $v;

        if ($v >= 1 && $v <= 2) {
            $aqiBom++;
        } elseif ($v == 3) {
            $aqiMedio++;
        } elseif ($v >= 4 && $v <= 5) {
            $aqiRuim++;
        }
    }

    $aqiMedioValor = $totalPontos > 0
        ? round($somaAqi / $totalPontos, 2)
        : 0;

    /* =====================================================
        SAÍDA FINAL PADRONIZADA
       ===================================================== */
    echo json_encode([
        "series" => $seriesAmostrada,
        "estatisticas" => [
            "aqi_medio"     => (float)$aqiMedioValor,
            "aqi_bom"       => $aqiBom,
            "aqi_medio_qtd" => $aqiMedio,
            "aqi_ruim"      => $aqiRuim
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar os dados."
    ]);
}
?>