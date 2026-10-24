<?php
$nomeUsuario = htmlspecialchars($_SESSION['usuario'] ?? 'Usuário');
?>
<header class="main-header">
    <div class="header-left">
        <h1>
            <i class="fa-solid fa-gauge-high"></i>
            Painel de Monitoramento
        </h1>
        <p>Bem-vindo, <?= $nomeUsuario ?>. Acompanhe as últimas leituras registradas.</p>
    </div>
</header>