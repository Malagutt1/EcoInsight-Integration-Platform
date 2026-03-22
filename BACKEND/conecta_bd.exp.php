<?php
// =========================
// 🔐 Configurações do banco
// =========================

// ⚠️ Copie este arquivo para "conecta_bd.php"
// e preencha com os dados do seu banco

$host = 'localhost';
$dbname = 'nome_do_banco';
$username = 'usuario';
$password = 'senha';

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    // Configurações do PDO
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Mensagem genérica (não expõe dados sensíveis)
    echo 'Erro na conexão com o banco de dados.';
}
?>