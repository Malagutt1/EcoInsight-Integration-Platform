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

    // =====================================================
    // 1. RECEBE OS PARÂMETROS
    // =====================================================

    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim = $_GET['dataFim'] ?? $_GET['fim'] ?? null;

    $limite = (int) ($_GET['limite'] ?? 50);

    if ($limite < 2) {
        $limite = 2;
    }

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

    // Valida as datas recebidas.
    foreach ([$dataInicio, $dataFim] as $data) {
        $dataValidada = DateTime::createFromFormat('!Y-m-d', $data);

        if (
            !$dataValidada ||
            $dataValidada->format('Y-m-d') !== $data
        ) {
            http_response_code(400);

            echo json_encode([
                "error" => "Data inválida. Use o formato YYYY-MM-DD."
            ]);

            exit;
        }
    }

    if ($dataInicio > $dataFim) {
        http_response_code(400);

        echo json_encode([
            "error" => "A data inicial não pode ser posterior à data final."
        ]);

        exit;
    }

    // =====================================================
    // 2. FUNÇÃO DE AMOSTRAGEM
    // Mantém o primeiro e o último ponto.
    // =====================================================

    function amostrarSerie(array $series, int $limite): array
    {
        $total = count($series);

        if ($total <= $limite) {
            return $series;
        }

        $resultado = [];
        $pontosIntermediarios = $limite - 2;

        $resultado[] = $series[0];

        if ($pontosIntermediarios > 0) {
            $step = ($total - 1) / ($pontosIntermediarios + 1);

            for ($i = 1; $i <= $pontosIntermediarios; $i++) {
                $index = (int) round($i * $step);

                if (isset($series[$index])) {
                    $resultado[] = $series[$index];
                }
            }
        }

        $resultado[] = $series[$total - 1];

        return $resultado;
    }

    // =====================================================
    // 3. BUSCA AS LEITURAS DE UM LOCAL
    // =====================================================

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
                    WHEN l.eco2 > 20000 THEN 20000
                    ELSE l.eco2
                END AS eco2

            FROM leituraptqa l

            INNER JOIN macptqa m
                ON m.idmacptqa = l.macptqa_idmacptqa

            WHERE l.datahora >= :dataInicio
              AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
              AND l.eco2 IS NOT NULL
              AND l.eco2 > 0
              AND m.local = :local

            ORDER BY l.datahora ASC
        ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':dataInicio' => $dataInicio,
            ':dataFim' => $dataFim,
            ':local' => $local
        ]);

        $dados = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $dados[] = [
                "dataleitura" => $row["dataleitura"],
                "horaleitura" => $row["horaleitura"],
                "eco2" => (float) $row["eco2"]
            ];
        }

        return $dados;
    }

    // =====================================================
    // 4. MODO FIXO
    // =====================================================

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

    // =====================================================
    // 5. MODO MÓVEL
    // =====================================================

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

    // =====================================================
    // 6. MODO AMBOS
    // Divide o limite entre as duas séries.
    // =====================================================

    $limiteMetade = max(2, intdiv($limite, 2));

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

    $seriesFixo = amostrarSerie($seriesFixo, $limiteMetade);
    $seriesMovel = amostrarSerie($seriesMovel, $limiteMetade);

    echo json_encode([
        "seriesFixo" => $seriesFixo,
        "seriesMovel" => $seriesMovel
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar o banco de dados."
    ], JSON_UNESCAPED_UNICODE);
}
?>