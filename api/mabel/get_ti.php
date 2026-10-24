<?php
// Temperatura interna da colmeia -> ti
// Definindo os cabeçalhos CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

include("../../backend/conecta_bd.php");

try {
    // Conexão com o banco
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Pega as datas do GET
    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;
    $limite     = (int)($_GET['limite'] ?? 150);

    // 🔥 Valida limite mínimo de 2
    if ($limite < 2) {
        $limite = 2;
    }

    if (!$dataInicio || !$dataFim) {
        echo json_encode(["error" => "Informe 'dataInicio' e 'dataFim' (ex: Data inicial: 2024-12-13 && Data final: 2025-08-07)"]);
        exit;
    }
    
    // 🔥 Busca TODAS as leituras primeiro (sem LIMIT)
    $sql = 'SELECT dataInclusao, horaInclusao, ti
            FROM leituramabel
            WHERE dataInclusao BETWEEN :dataInicio AND :dataFim
            ORDER BY dataInclusao ASC, horaInclusao ASC';

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':dataInicio', $dataInicio, PDO::PARAM_STR);
    $stmt->bindParam(':dataFim', $dataFim, PDO::PARAM_STR);
    $stmt->execute();

    $allRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($allRows) === 0) {
        echo json_encode(["series" => []]);
        exit;
    }

    $result = [];
    $totalRows = count($allRows);

    // 🔥 Se tem menos leituras que o limite, retorna todas
    if ($totalRows <= $limite) {
        $result = array_map(fn($row) => [
            "dataInclusao" => $row["dataInclusao"],
            "horaInclusao" => $row["horaInclusao"] ?? "00:00:00",
            "ti" => isset($row["ti"]) ? (float)$row["ti"] : null
        ], $allRows);
    } else {
        // 🔥 Distribui uniformemente: EXATAMENTE $limite itens
        $indices = [];
        
        // Calcula o intervalo exato entre os pontos
        $step = ($totalRows - 1) / ($limite - 1);
        
        // Gera exatamente $limite índices uniformemente distribuídos
        for ($i = 0; $i < $limite; $i++) {
            $indices[] = (int)round($i * $step);
        }
        
        // Remove duplicatas que podem ter ocorrido no arredondamento
        $indices = array_unique($indices);
        sort($indices);
        
        // Se após remover duplicatas ficou com menos, adiciona os que faltam
        while (count($indices) < $limite) {
            for ($i = 0; $i < $totalRows; $i++) {
                if (!in_array($i, $indices)) {
                    $indices[] = $i;
                    if (count($indices) >= $limite) break;
                }
            }
        }
        
        // Garante exatamente $limite e ordena
        $indices = array_slice(array_unique($indices), 0, $limite);
        sort($indices);
        
        // Pega as leituras nos índices calculados
        foreach ($indices as $idx) {
            $row = $allRows[$idx];
            $result[] = [
                "dataInclusao" => $row["dataInclusao"],
                "horaInclusao" => $row["horaInclusao"] ?? "00:00:00",
                "ti" => isset($row["ti"]) ? (float)$row["ti"] : null
            ];
        }
    }

    // Retorna o JSON formatado
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["series" => $result], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch(PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>