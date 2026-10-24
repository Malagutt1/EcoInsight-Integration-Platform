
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
        FUNÇÃO DE AMOSTRAGEM
       ===================================================== */
    function amostrarSerie(array $series, int $limite): array
    {
        $total = count($series);

        if ($total <= $limite) {
            return $series;
        }

        $resultado = [];
        $pontosIntermediarios = max($limite - 2, 0);

        // Mantém o primeiro ponto
        $resultado[] = $series[0];

        if ($pontosIntermediarios > 0) {
            $step = $total / ($pontosIntermediarios + 1);

            for ($i = 1; $i <= $pontosIntermediarios; $i++) {
                $index = (int) floor($i * $step);

                if (isset($series[$index])) {
                    $resultado[] = $series[$index];
                }
            }
        }

        // Mantém o último ponto
        $resultado[] = $series[$total - 1];

        return $resultado;
    }

    /* =====================================================
        CONSULTA PRINCIPAL: MÓVEL POR LOCALIZAÇÃO
       ===================================================== */
    $sql = "
        SELECT
            DATE(l.datahora) AS dataleitura,
            TIME(l.datahora) AS horaleitura,
            l.temperatura
        FROM leituraptqa l
        INNER JOIN macptqa m
            ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE m.local = 'movel'
          AND l.datahora >= :dataInicio
          AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
          AND l.temperatura BETWEEN 0 AND 60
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

    // Ordenação cronológica para o desenho correto do gráfico
    $sql .= " ORDER BY l.datahora ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $dados = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $dados[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "temperatura" => (float)$row["temperatura"]
        ];
    }

    // Reduz a quantidade de pontos usando a função de amostragem
    $seriesAmostrada = amostrarSerie($dados, $limite);

    // Retorna o JSON sem estatísticas adicionais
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
