<?php
$host = "localhost";
$username = "miguelde_oficina3";
$password = "oficina3";
$dbname = "miguelde_oficina3";

try {
    // Agora usando $host (que foi definido acima)
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    
    // Recomendo usar ERRMODE_EXCEPTION para o JSON conseguir capturar o erro no catch
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
} catch(PDOException $e) {
    // Se der erro aqui, ele retorna um JSON de erro para não quebrar o seu gráfico/tabela
    header('Content-Type: application/json');
    die(json_encode(["error" => "Falha na conexão: " . $e->getMessage()]));
}
?>