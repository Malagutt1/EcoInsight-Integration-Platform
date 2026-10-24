<?php
session_start();

// 1. Limpa as variáveis da sessão na memória do script
$_SESSION = array();

// 2. Destrói a sessão no servidor
session_destroy();

// 3. Limpa os cookies do "Lembrar-me" (força o vencimento deles no navegador)
if (isset($_COOKIE['lembrar_login'])) {
    setcookie('lembrar_login', '', time() - 3600, '/');
}
if (isset($_COOKIE['lembrar_idusuario'])) {
    setcookie('lembrar_idusuario', '', time() - 3600, '/');
}

// 4. Redireciona o usuário para a página inicial ou de login
header('Location: ../');
exit();
?>