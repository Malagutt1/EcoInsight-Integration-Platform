<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

include("../../backend/conecta_bd.php");

const DATA_MINIMA = '2025-03-26';

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // =====================================================
    // 1. RECEBE E VALIDA OS PARÂMETROS
    // =====================================================

    $dataInicio = $_GET['dataInicio'] ?? null;
    $tipo = strtolower($_GET['tipo'] ?? 'ambos');

    if (!in_array($tipo, ['ambos', 'fixo', 'movel'], true)) {
        $tipo = 'ambos';
    }

    if (!$dataInicio) {
        http_response_code(400);

        echo json_encode([
            "error" => "Informe dataInicio no formato YYYY-MM-DD"
        ]);

        exit;
    }

    // Valida se a data realmente existe no formato esperado.
    $dataValidada = DateTime::createFromFormat('!Y-m-d', $dataInicio);

    if (
        !$dataValidada ||
        $dataValidada->format('Y-m-d') !== $dataInicio
    ) {
        http_response_code(400);

        echo json_encode([
            "error" => "Data inválida. Use o formato YYYY-MM-DD."
        ]);

        exit;
    }

    // Impede consultas anteriores à data mínima permitida.
    if ($dataInicio < DATA_MINIMA) {
        $dataInicio = DATA_MINIMA;
    }

    // =====================================================
    // 2. DEFINE O INTERVALO DO MÊS
    // =====================================================

    $mesInicio = date("Y-m-01", strtotime($dataInicio));
    $mesFim = date("Y-m-t", strtotime($dataInicio));

    // =====================================================
    // 3. BUSCA OS 5 DIAS COM MAIOR MÉDIA DE ECO2
    // =====================================================

    function buscarTop5PorLocal(
        PDO $conn,
        string $mesInicio,
        string $mesFim,
        string $local
    ): array {

        $sql = "
            SELECT
                DATE(l.datahora) AS dataleitura,
                ROUND(AVG(l.eco2), 2) AS media_eco2
            FROM leituraptqa l
            INNER JOIN macptqa m
                ON m.idmacptqa = l.macptqa_idmacptqa
            WHERE l.datahora >= :mesInicio
              AND l.datahora < DATE_ADD(:mesFim, INTERVAL 1 DAY)
              AND m.local = :local
            GROUP BY DATE(l.datahora)
            ORDER BY media_eco2 DESC
            LIMIT 5
        ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':mesInicio' => $mesInicio,
            ':mesFim' => $mesFim,
            ':local' => $local
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // =====================================================
    // 4. MODO FIXO OU MÓVEL
    // =====================================================

    if ($tipo === "fixo" || $tipo === "movel") {

        $dados = buscarTop5PorLocal(
            $conn,
            $mesInicio,
            $mesFim,
            $tipo
        );

        $series = [];

        foreach ($dados as $row) {
            $series[] = [
                "dataleitura" => $row["dataleitura"],
                "media_eco2" => (float) $row["media_eco2"]
            ];
        }

        echo json_encode(
            ["series" => $series],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );

        exit;
    }

    // =====================================================
    // 5. MODO AMBOS
    // Busca os 5 piores dias de cada local separadamente.
    // =====================================================

    $top5Fixo = buscarTop5PorLocal(
        $conn,
        $mesInicio,
        $mesFim,
        "fixo"
    );

    $top5Movel = buscarTop5PorLocal(
        $conn,
        $mesInicio,
        $mesFim,
        "movel"
    );

    $seriesFixo = [];
    $seriesMovel = [];

    foreach ($top5Fixo as $row) {
        $seriesFixo[] = [
            "dataleitura" => $row["dataleitura"],
            "media_eco2" => (float) $row["media_eco2"]
        ];
    }

    foreach ($top5Movel as $row) {
        $seriesMovel[] = [
            "dataleitura" => $row["dataleitura"],
            "media_eco2" => (float) $row["media_eco2"]
        ];
    }

    // =====================================================
    // 6. RETORNA O JSON
    // =====================================================

    echo json_encode(
        [
            "seriesFixo" => $seriesFixo,
            "seriesMovel" => $seriesMovel
        ],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erro ao consultar o banco de dados."
    ], JSON_UNESCAPED_UNICODE);
}
?>