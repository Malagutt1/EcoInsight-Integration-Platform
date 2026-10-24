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

    // Parâmetros recebidos pela API
    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim'] ?? $_GET['fim'] ?? null;
    $tipo       = strtolower($_GET['tipo'] ?? 'ambos');

    // Valida o tipo de equipamento
    if (!in_array($tipo, ['ambos', 'fixo', 'movel'])) {
        $tipo = 'ambos';
    }

    if (!$dataInicio || !$dataFim) {
        echo json_encode([
            "error" => "Informe dataInicio e dataFim no formato YYYY-MM-DD"
        ]);
        exit;
    }

    // Filtro por tipo de equipamento
    $whereTipo = "";

    if ($tipo === 'fixo' || $tipo === 'movel') {
        $whereTipo = " AND m.local = :tipo ";
    }

    // Consulta utilizando a nova coluna datahora
    $sql = "SELECT
                DATE(l.datahora) AS dataleitura,
                TIME(l.datahora) AS horaleitura,
                l.pressao,
                l.temperatura,
                l.eco2,
                l.tvoc,
                l.umidade,
                l.aqi
            FROM leituraptqa l
            INNER JOIN macptqa m
                ON m.idmacptqa = l.macptqa_idmacptqa
            WHERE l.datahora >= :dataInicio
              AND l.datahora < DATE_ADD(:dataFim, INTERVAL 1 DAY)
              $whereTipo
            ORDER BY l.datahora ASC";

    $stmt = $conn->prepare($sql);

    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);

    if ($tipo === 'fixo' || $tipo === 'movel') {
        $stmt->bindParam(':tipo', $tipo);
    }

    $stmt->execute();

    // Monta a resposta da API
    $series = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $series[] = [
            "dataleitura" => $row["dataleitura"],
            "horaleitura" => $row["horaleitura"],
            "pressao"     => isset($row["pressao"]) ? (float)$row["pressao"] : null,
            "temperatura" => isset($row["temperatura"]) ? (float)$row["temperatura"] : null,
            "eco2"        => isset($row["eco2"]) ? (float)$row["eco2"] : null,
            "tvoc"        => isset($row["tvoc"]) ? (float)$row["tvoc"] : null,
            "umidade"     => isset($row["umidade"]) ? (float)$row["umidade"] : null,
            "aqi"         => isset($row["aqi"]) ? (int)$row["aqi"] : null
        ];
    }

    echo json_encode(
        ["series" => $series],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

} catch (PDOException $e) {
    echo json_encode([
        "error" => "Erro ao consultar as leituras."
    ]);
}
?>