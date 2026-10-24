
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
        echo json_encode([
            "error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"
        ]);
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

        $ultimo = $series[$total - 1];

        if (end($resultado) !== $ultimo) {
            $resultado[] = $ultimo;
        }

        return $resultado;
    }

    /* =====================================================
        CONSULTA PRINCIPAL (Exclusivo Móvel por Localização)
       ===================================================== */
    $sql = "
        SELECT
            DATE(l.datahora) AS dataleitura,
            TIME(l.datahora) AS horaleitura,
            l.tvoc
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE m.local = 'movel'
          AND l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND l.tvoc > 20
          AND l.tvoc < 5000
    ";

    $params = [
        ':dataInicio' => $dataInicio,
        ':dataFim'    => $dataFim
    ];

    // Adiciona o filtro de localização caso seja informado
    if (!empty($localizacao)) {
        $sql .= " AND l.macptqa_idmacptqa IN (
                    SELECT o.macptqaptqa_idmacptqa
                    FROM origem o
                    JOIN localidade loc
                        ON o.localidade_idlocalidade = loc.idlocalidade
                    WHERE loc.nome LIKE :loc
                  )";

        $params[':loc'] = "%$localizacao%";
    }

    // Ordena cronologicamente usando a nova coluna
    $sql .= " ORDER BY l.datahora ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $dados = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $dados[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "tvoc"        => (float)$row["tvoc"]
        ];
    }

    // Reduz a quantidade de pontos usando o algoritmo linear de tempo
    $seriesAmostrada = amostrarSerie($dados, $limite);

    // Retorna o JSON com a chave series
    echo json_encode([
        "series" => $seriesAmostrada
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Erro ao consultar os dados."
    ]);
}
?>
