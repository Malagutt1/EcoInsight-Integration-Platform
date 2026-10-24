<?php
// Pega apenas o nome do arquivo atual
$pagina_atual = basename($_SERVER['PHP_SELF']);

// Obter dados da sessão
$nomeUsuario = $_SESSION['usuario'] ?? 'Usuário';
$primeiraLetra = strtoupper(substr($nomeUsuario, 0, 1));
$isAdm = (int)($_SESSION['isadm'] ?? 0);

// Definição dos itens do menu da Sidebar
$menu_itens = [
    [
        'href'        => 'painel.php',
        'icon'        => 'fas fa-chart-line',
        'title'       => 'Painel',
        'label'       => 'Painel',
        'somente_adm' => false // Qualquer usuário pode ver
    ],
    [
        'href'        => 'gerenciarusuarios.php',
        'icon'        => 'fas fa-users',
        'title'       => 'Usuários',
        'label'       => 'Usuários',
        'somente_adm' => true // Apenas Administrador
    ],
    [
        'href'        => 'locais.php',
        'icon'        => 'fas fa-map-marker-alt',
        'title'       => 'Locais',
        'label'       => 'Locais',
        'somente_adm' => true // Apenas Administrador
    ],
    [
        'href'        => 'dispositivos.php',
        'icon'        => 'fas fa-microchip',
        'title'       => 'Dispositivos',
        'label'       => 'Dispositivos',
        'somente_adm' => true // Apenas Administrador
    ],
    [
        'href'        => 'leitura.php',
        'icon'        => 'fas fa-wind',
        'title'       => 'Leituras',
        'label'       => 'Leituras',
        'somente_adm' => true // Apenas Administrador
    ],
];
?>

<div class="sidebar-overlay"></div>

<aside class="sidebar" id="sidebar">

    <button class="sidebar-toggle-btn" id="sidebarToggle" type="button" aria-label="Colapsar/Expandir menu" title="Colapsar/Expandir">
        <i class="fas fa-chevron-left"></i>
    </button>

    <div class="sidebar-top">
        
        <div class="logo-area">
            <img src="../ASSETS/IMG/logo_petequinha.png" alt="Logo PETEQUINHA">
            <div>
                <h2>PETEQUINHA</h2>
                <span>PTQA MÓVEL</span>
            </div>
        </div>

        <nav class="sidebar-nav">

            <?php 
            foreach ($menu_itens as $item): 
                // Se o item for exclusivo de ADM e o usuário NÃO for ADM, pula para o próximo item
                if ($item['somente_adm'] && $isAdm !== 1) {
                    continue;
                }
                
                // Define a classe active se for a página atual
                $activeClass = ($pagina_atual == $item['href']) ? 'active' : '';
            ?>
                <a href="<?= $item['href'] ?>" class="nav-item <?= $activeClass ?>" title="<?= $item['title'] ?>">
                    <i class="<?= $item['icon'] ?>"></i>
                    <span><?= $item['label'] ?></span>
                </a>
            <?php endforeach; ?>

        </nav>

    </div>

    <div class="sidebar-bottom">
        
        <button class="user-menu-trigger" type="button" aria-label="Abrir menu do usuário" title="<?= htmlspecialchars($nomeUsuario) ?>">
            <div class="user-avatar <?= $isAdm === 1 ? 'adm' : 'user' ?>">
                <?= htmlspecialchars($primeiraLetra) ?>
            </div>
            <div class="user-info-text">
                <p class="user-name"><?= htmlspecialchars($nomeUsuario) ?></p>
                <span class="user-role"><?= $isAdm === 1 ? 'Administrador' : 'Usuário' ?></span>
            </div>
            <i class="fas fa-chevron-down user-menu-icon"></i>
        </button>

        <div class="user-menu">
            <a href="userprofile.php" class="user-menu-item">
                <i class="fas fa-user-circle"></i>
                <span>Meu Perfil</span>
            </a>
            <a href="logout.php" class="user-menu-item logout-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Sair</span>
            </a>
        </div>

    </div>

</aside>