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

        // Preserva o primeiro ponto
        $resultado[] = $series[0];

        // Seleciona pontos distribuídos ao longo da série
        if ($pontosIntermediarios > 0) {
            $step = ($total - 1) / ($pontosIntermediarios + 1);

            for ($i = 1; $i <= $pontosIntermediarios; $i++) {
                $index = (int) round($i * $step);

                $resultado[] = $series[$index];
            }
        }

        // Preserva o último ponto
        $resultado[] = $series[$total - 1];

        return $resultado;
    }

    /* =====================================================
       FUNÇÃO DE BUSCA
       IGNORA PRESSÃO NULA, ZERADA OU FORA DO LIMITE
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
                l.pressao
            FROM leituraptqa l
            INNER JOIN macptqa m
                ON m.idmacptqa = l.macptqa_idmacptqa
            WHERE l.datahora >= :dataInicio
              AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
              AND l.pressao IS NOT NULL
              AND l.pressao > 0
              AND l.pressao < 1000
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
                "pressao"     => (float)$row["pressao"]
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
        "error" => "Erro ao consultar as leituras."
    ]);
}
?>