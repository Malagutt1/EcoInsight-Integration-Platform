<?php
session_start();
require_once '../backend/conecta_bd.php';

if (isset($_SESSION['idusuario'])) {
    header('Location: painel.php');
    exit();
}
if (isset($_COOKIE['lembrar_idusuario']) && isset($_COOKIE['lembrar_login'])) {
    global $conn;
    if (isset($conn) && $conn) {
        try {
            // Verifica no banco se os dados do cookie batem com um usuário real
            $sql = "SELECT * FROM usuario WHERE idusuario = ? AND login = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$_COOKIE['lembrar_idusuario'], $_COOKIE['lembrar_login']]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario) {
                // Recria a sessão com os dados do banco
                $_SESSION['usuario'] = $usuario['nome'];
                $_SESSION['idusuario'] = $usuario['idusuario'];
                $_SESSION['isadm'] = $usuario['isadm'];

                // Redireciona para o painel
                header('Location: painel.php');
                exit();
            } else {
                // Se os cookies forem inválidos ou o usuário não existir mais, apaga por segurança
                setcookie('lembrar_login', '', time() - 3600, '/');
                setcookie('lembrar_idusuario', '', time() - 3600, '/');
            }
        } catch (PDOException $e) {
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    global $conn;
    $login = trim($_POST['login'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $lembrar = isset($_POST['lembrar']) ? true : false;

    try {
        if (isset($conn) && $conn) {
            $sql = "SELECT * FROM usuario WHERE login = ? OR email = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$login, $login]);

            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario && password_verify($senha, $usuario['senha'])) {
                $_SESSION['usuario'] = $usuario['nome'];
                $_SESSION['idusuario'] = $usuario['idusuario'];
                $_SESSION['isadm'] = $usuario['isadm'];

                // Função Lembrar-me
                if ($lembrar) {
                    setcookie('lembrar_login', $login, time() + (30 * 24 * 60 * 60), '/');
                    setcookie('lembrar_idusuario', $usuario['idusuario'], time() + (30 * 24 * 60 * 60), '/');
                } else {
                    setcookie('lembrar_login', '', time() - 3600, '/');
                    setcookie('lembrar_idusuario', '', time() - 3600, '/');
                }

                header('Location: painel.php');
                exit();
            } else {
                $_SESSION['mensagem'] = "Login ou senha inválidos!";
                $_SESSION['tipo_alerta'] = 'danger';
            }
        } else {
            $_SESSION['mensagem'] = "Erro ao conectar ao banco de dados!";
            $_SESSION['tipo_alerta'] = 'danger';
        }
    } catch (PDOException $e) {
        $_SESSION['mensagem'] = "Erro: " . $e->getMessage();
        $_SESSION['tipo_alerta'] = 'danger';
    }
}
$login_lembrado = $_COOKIE['lembrar_login'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#6B3FA0">
    <title>Login - PETEQUINHA | PTQA - MÓVEL</title>
    <link rel="shortcut icon" href="../ASSETS/IMG/icone_navegador_ptqa.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../ASSETS/CSS/stylelogin.css">
</head>

<body>
    <div class="login-wrapper">
        <!-- Background com elementos decorativos -->
        <div class="background-decorations">
            <!-- Nuvens animadas -->
            <svg class="cloud-container" viewBox="0 0 1200 400" preserveAspectRatio="xMidYMid slice">
                <!-- Nuvem 1 (Grande) -->
                <path class="cloud cloud-1" d="M 100,150 Q 80,100 150,80 Q 200,60 250,80 Q 270,60 310,80 Q 330,100 320,150 Z" fill="rgba(255,255,255,0.15)" />

                <!-- Nuvem 2 (Média) -->
                <path class="cloud cloud-2" d="M 800,250 Q 780,200 850,180 Q 900,160 950,180 Q 970,200 960,250 Z" fill="rgba(255,255,255,0.12)" />

                <!-- Nuvem 3 (Pequena) -->
                <path class="cloud cloud-3" d="M 1000,80 Q 990,50 1030,40 Q 1060,35 1080,50 Q 1090,70 1080,85 Z" fill="rgba(255,255,255,0.1)" />

                <!-- Nuvem 4 (Grande - direita) -->
                <path class="cloud cloud-4" d="M 200,320 Q 180,270 250,250 Q 300,230 350,250 Q 370,270 360,320 Z" fill="rgba(255,255,255,0.13)" />
            </svg>

            <!-- Elementos decorativos flutuantes -->
            <div class="decoration-element deco-1"></div>
            <div class="decoration-element deco-2"></div>
            <div class="decoration-element deco-3"></div>
            <div class="decoration-element deco-4"></div>
            <div class="decoration-element deco-5"></div>
        </div>

        <!-- LAYOUT DESKTOP (HORIZONTAL) -->
        <div class="login-container desktop-layout">
            <!-- Seção Esquerda - Informações -->
            <div class="login-info-section">
                <div class="info-content">
                    <div class="info-header">
                        <img src="../ASSETS/IMG/logo_petequinha.png" alt="Logo PETEQUINHA" class="info-logo" onerror="this.style.display='none';">
                    </div>
                    <h1 class="info-title">PETEQUINHA</h1>
                    <p class="info-subtitle">PTQA - MÓVEL</p>
                    <p class="info-description">Projeto de Teste de Qualidade do Ar</p>

                    <div class="info-features">
                        <div class="feature">
                            <i class="fas fa-wind"></i>
                            <span>Monitoramento de Qualidade</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-chart-line"></i>
                            <span>Dados em Tempo Real</span>
                        </div>
                    </div>

                    <div class="info-footer">
                        <p class="slogan-text">
                            <i class="fas fa-wind"></i>
                            Cuidar do ar é cuidar da vida.
                        </p>
                        <p class="mission-text">
                            <strong>PETEQUINHA</strong> – Pequeno no tamanho, <strong>gigante na missão!</strong>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Seção Direita - Formulário de Login -->
            <div class="login-form-section">
                <div class="login-card">
                    <h2 class="form-title">Bem-vindo!</h2>
                    <p class="form-subtitle">Faça login para continuar</p>

                    <!-- Alertas -->
                    <?php if (isset($_SESSION['mensagem'])): ?>
                        <div class="alert alert-<?= $_SESSION['tipo_alerta'] ?? 'danger' ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?= ($_SESSION['tipo_alerta'] ?? 'danger') === 'danger' ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <span class="alert-message"><?= htmlspecialchars($_SESSION['mensagem']) ?></span>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <?php unset($_SESSION['mensagem']); ?>
                    <?php endif; ?>

                    <!-- Formulário -->
                    <form method="POST" action="" class="login-form" id="loginForm" autocomplete="on">
                        <!-- Campo Login -->
                        <div class="form-group">
                            <label for="login" class="input-label">Login ou Email</label>
                            <div class="input-wrapper">
                                <i class="fas fa-user input-icon"></i>
                                <input
                                    type="text"
                                    name="login"
                                    id="login"
                                    class="form-control custom-input"
                                    placeholder="Digite seu usuário ou email"
                                    value="<?= htmlspecialchars($login_lembrado) ?>"
                                    required
                                    autocomplete="username">
                            </div>
                        </div>

                        <!-- Campo Senha -->
                        <div class="form-group">
                            <label for="senha" class="input-label">Senha</label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock input-icon"></i>
                                <input
                                    type="password"
                                    name="senha"
                                    id="senha"
                                    class="form-control custom-input"
                                    placeholder="Digite sua senha"
                                    required
                                    autocomplete="current-password">
                                <button type="button" class="toggle-password" id="togglePassword" aria-label="Mostrar/Ocultar senha">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Ações Secundárias -->
                        <div class="form-row-actions">
                            <label class="remember-me">
                                <input type="checkbox" name="lembrar" id="lembrar" <?= !empty($login_lembrado) ? 'checked' : '' ?> autocomplete="off">
                                <span class="checkmark"></span>
                                <span class="remember-text">Lembrar-me</span>
                            </label>
                            <!-- <a href="recuperar-senha.php" class="forgot-password">Esqueceu a senha?</a> -->
                        </div>

                        <!-- Botão Entrar -->
                        <button type="submit" class="btn-login" id="btnLogin">
                            <span class="btn-text">Entrar</span>
                            <i class="fas fa-arrow-right btn-icon"></i>
                        </button>

                        <a href="cadastro.php" rel="noopener noreferrer" class="btn-about" style="margin-top: 15px;">
                            <i class="fas fa-user-plus"></i>
                            <span>Cadastre-se</span>
                        </a>

                        <a href="https://oi3.migueldebarba.com.br/PTQA-MOVEL/" target="_blank" rel="noopener noreferrer" class="btn-about" style="margin-top: 10px;">
                            <i class="fas fa-info-circle"></i>
                            <span>Sobre o PTQA MÓVEL</span>
                        </a>
                    </form>
                </div>
            </div>
        </div>

        <!-- LAYOUT MOBILE (VERTICAL) -->
        <div class="login-container mobile-layout">
            <div class="mobile-card">
                <!-- Header Mobile -->
                <div class="mobile-header">
                    <img src="../ASSETS/IMG/logo_petequinha.png" alt="Logo PETEQUINHA" class="mobile-logo" onerror="this.style.display='none';">
                    <h1 class="mobile-title">PETEQUINHA</h1>
                    <p class="mobile-subtitle">PTQA - MÓVEL</p>
                </div>

                <!-- Body Mobile -->
                <div class="mobile-body">
                    <!-- Alertas -->
                    <?php if (isset($_SESSION['mensagem'])): ?>
                        <div class="alert alert-<?= $_SESSION['tipo_alerta'] ?? 'danger' ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?= ($_SESSION['tipo_alerta'] ?? 'danger') === 'danger' ? 'exclamation-circle' : 'check-circle' ?>"></i>
                            <span class="alert-message"><?= htmlspecialchars($_SESSION['mensagem']) ?></span>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <?php unset($_SESSION['mensagem']); ?>
                    <?php endif; ?>

                    <!-- Formulário Mobile -->
                    <form method="POST" action="" class="login-form-mobile" id="loginFormMobile" autocomplete="on">
                        <!-- Campo Login -->
                        <div class="form-group-mobile">
                            <label for="login-mobile" class="input-label-mobile">Login</label>
                            <div class="input-wrapper-mobile">
                                <i class="fas fa-user input-icon-mobile"></i>
                                <input
                                    type="text"
                                    name="login"
                                    id="login-mobile"
                                    class="custom-input-mobile"
                                    placeholder="Usuário ou email"
                                    value="<?= htmlspecialchars($login_lembrado) ?>"
                                    required
                                    autocomplete="username">
                            </div>
                        </div>

                        <!-- Campo Senha -->
                        <div class="form-group-mobile">
                            <label for="senha-mobile" class="input-label-mobile">Senha</label>
                            <div class="input-wrapper-mobile">
                                <i class="fas fa-lock input-icon-mobile"></i>
                                <input
                                    type="password"
                                    name="senha"
                                    id="senha-mobile"
                                    class="custom-input-mobile"
                                    placeholder="Sua senha"
                                    required
                                    autocomplete="current-password">
                                <button type="button" class="toggle-password-mobile" id="togglePasswordMobile">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Ações -->
                        <label class="remember-me-mobile">
                            <input type="checkbox" name="lembrar" id="lembrar-mobile" <?= !empty($login_lembrado) ? 'checked' : '' ?> autocomplete="off">
                            <span class="checkmark-mobile"></span>
                            <span>Lembrar-me</span>
                        </label>

                        <!-- Botão Entrar -->
                        <button type="submit" class="btn-login-mobile">
                            <span>Entrar</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>

                        <!-- Link Recuperar Senha -->
                        <a href="recuperar-senha.php" class="forgot-password-mobile">Esqueceu sua senha?</a>
                    </form>
                </div>

                <!-- Footer Mobile -->
                <div class="mobile-footer">
                    <p class="mobile-slogan">
                        <i class="fas fa-wind"></i> Cuidar do ar é cuidar da vida.
                    </p>
                    <a href="https://oi3.migueldebarba.com.br/PTQA-MOVEL/" target="_blank" rel="noopener noreferrer" class="btn-info-mobile">
                        <i class="fas fa-info-circle"></i> Sobre
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
        // Toggle Senha Desktop
        const togglePasswordBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('senha');
        if (togglePasswordBtn) {
            togglePasswordBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }

        // Toggle Senha Mobile
        const togglePasswordBtnMobile = document.getElementById('togglePasswordMobile');
        const passwordInputMobile = document.getElementById('senha-mobile');
        if (togglePasswordBtnMobile) {
            togglePasswordBtnMobile.addEventListener('click', function(e) {
                e.preventDefault();
                const type = passwordInputMobile.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInputMobile.setAttribute('type', type);
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }

        // Animações ao carregar
        document.addEventListener('DOMContentLoaded', function() {
            const desktopLayout = document.querySelector('.desktop-layout');
            const mobileLayout = document.querySelector('.mobile-layout');
            if (desktopLayout) desktopLayout.classList.add('fade-in');
            if (mobileLayout) mobileLayout.classList.add('fade-in');
        });

        // Fechar alertas
        document.querySelectorAll('.alert .close').forEach(closeBtn => {
            closeBtn.addEventListener('click', function() {
                this.closest('.alert').classList.remove('show');
                setTimeout(() => {
                    this.closest('.alert').remove();
                }, 300);
            });
        });
    </script>
</body>

</html>