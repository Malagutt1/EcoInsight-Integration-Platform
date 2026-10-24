<?php
// Conexão com o primeiro banco da OI turma do Heitor

try {
    $db1 = new PDO("mysql:host=localhost;dbname=miguelde_oficina3", "miguelde_oficina3", "oficina3");
    $db1->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão com banco 1: " . $e->getMessage());
}


// Dados a serem inseridos


$Mac = $_POST['MMac'];
$Eco2 = $_POST['SSeCO2'];
$Tvoc = $_POST['SStvoc'];
$Aqi = $_POST['SSaqi'];
$Temperatura = $_POST['SStemperatura'];
$Umidade = $_POST['SSumidade'];

$h = "3"; //HORAS DO FUSO ((BRASÍLIA = -3) COLOCA-SE SEM O SINAL -).
$hm = $h * 60;
$ms = $hm * 60;

$gmdata = gmdate("Y/m/d", time() - ($ms));
$gmhora = gmdate("H:i:s", time() - ($ms));
date_default_timezone_set('America/Sao_Paulo');

try {
    // Inicia transação no primeiro banco - OI3/2026 Heitor
    $db1->beginTransaction();
    $stmt1 = $db1->prepare("INSERT INTO leituraptqa (dataleitura, horaleitura,macptqa_idmacptqa,temperatura,eco2,tvoc,umidade,aqi) VALUES (?,?,?,?,?,?,?,?)");
    $stmt1->execute([$gmdata, $gmhora, $Mac, $Temperatura, $Eco2, $Tvoc, $Umidade, $Aqi]);
    $db1->commit();

    echo "Dados inseridos com sucesso nos dois bancos!";
} catch (PDOException $e) {
    // Em caso de erro, desfaz as alterações
    //$db1->rollBack();
    //$db2->rollBack();
    echo "Erro ao inserir dados: " . $e->getMessage();
}
