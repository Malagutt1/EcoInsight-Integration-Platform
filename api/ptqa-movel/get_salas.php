<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include("../../backend/conecta_bd.php");

try {

    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "
        SELECT bloco, nome
        FROM localidade
        ORDER BY bloco, nome
    ";

    $stmt = $conn->query($sql);
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $blocos = [];

    foreach ($dados as $row) {

        $bloco = $row['bloco'];
        $sala = $row['nome'];

        if (!isset($blocos[$bloco])) {
            $blocos[$bloco] = [
                "nome" => $bloco,
                "salas" => []
            ];
        }

        $blocos[$bloco]["salas"][] = strtolower($sala);
    }

    echo json_encode([
        "blocos" => array_values($blocos)
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "erro" => "Erro de conexão: " . $e->getMessage()
    ]);
}
?>