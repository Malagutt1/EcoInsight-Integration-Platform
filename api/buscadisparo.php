<?php
include("../backend/conecta_bd.php");

try {
    $my_Db_Connection = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $my_Db_Connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_WARNING);

    // Consulta SQL
    $stmt = $my_Db_Connection->query("SELECT * FROM macptqa");
    $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retorna como JSON
    echo json_encode($resultado);
} catch (PDOException $e) {
    echo json_encode(['erro' => 'Erro de conex達o: ' . $e->getMessage()]);
}
