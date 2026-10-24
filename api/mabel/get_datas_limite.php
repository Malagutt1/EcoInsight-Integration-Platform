<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include("../../backend/conecta_bd.php");

try {
    //$conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  
    $sql = "SELECT MIN(DATE(datainclusao)) AS minData, MAX(DATE(datainclusao)) AS maxData FROM leituramabel";
    $stmt = $conn->query($sql);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
  
    // Normaliza formato das datas para YYYY-MM-DD
    $minData = date("Y-m-d", strtotime($row['minData']));
    $maxData = date("Y-m-d", strtotime($row['maxData']));
  
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
      "minData" => $minData,
      "maxData" => $maxData
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
  
  } catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
  }
  ?>