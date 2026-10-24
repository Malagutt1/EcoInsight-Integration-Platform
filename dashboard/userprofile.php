<?php
require_once 'includes/auth.php';
require_once '../backend/conecta_bd.php';
global $conn;

$idusuario = (int) $_SESSION['idusuario'];
$mensagem = '';
$erro = '';

/* =========================================================
   GERAÇÃO DO TOKEN CSRF (Caso não exista)
========================================================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* =========================================================
   PROCESSAMENTO DO FORMULÁRIO (POST)
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifica Token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $erro = 'Falha de validação de segurança (CSRF). Tente novamente.';
    } else {
        // Coleta e sanitiza os dados informados
        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $telefone = trim($_POST['telefone']);
        $datanascimento = $_POST['datanascimento'];
        $login = trim($_POST['login']);
        $senha_atual = $_POST['senha_atual'];
        $nova_senha = $_POST['nova_senha'];

        // Validações básicas obrigatórias
        if (empty($nome) || empty($datanascimento) || empty($login)) {
            $erro = 'Por favor, preencha os campos obrigatórios (Nome, Data de Nascimento e Login).';
        } else {
            // Verifica se o Login já existe para OUTRO usuário
            $sqlCheck = "SELECT idusuario FROM usuario WHERE login = ? AND idusuario != ?";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->execute([$login, $idusuario]);

            if ($stmtCheck->fetch()) {
                $erro = 'Este login já está sendo utilizado por outro usuário.';
            } else {
                // Busca a senha atual registrada para validação/alteração
                $sqlPass = "SELECT senha FROM usuario WHERE idusuario = ? LIMIT 1";
                $stmtPass = $conn->prepare($sqlPass);
                $stmtPass->execute([$idusuario]);
                $userPassData = $stmtPass->fetch(PDO::FETCH_ASSOC);

                $senhaHashFinal = $userPassData['senha'];

                // Se o usuário digitou uma nova senha, ele PRECISA validar com a senha atual
                if (!empty($nova_senha)) {
                    if (empty($senha_atual)) {
                        $erro = 'Para alterar a senha, você precisa informar sua Senha Atual.';
                    } elseif (!password_verify($senha_atual, $userPassData['senha'])) {
                        $erro = 'A Senha Atual informada está incorreta.';
                    } // Validação de complexidade forte da nova senha no Backend
                    elseif (
                        strlen($nova_senha) < 8 ||
                        !preg_match('/[A-Z]/', $nova_senha) ||
                        !preg_match('/[a-z]/', $nova_senha) ||
                        !preg_match('/[0-9]/', $nova_senha) ||
                        !preg_match('/[^A-Za-z0-9]/', $nova_senha)
                    ) {
                        $erro = 'A nova senha não atende aos requisitos mínimos de segurança.';
                    } else {
                        // Tudo certo, faz o hash da nova senha usando a API nativa segura do PHP
                        $senhaHashFinal = password_hash($nova_senha, PASSWORD_BCRYPT);
                    }
                }

                // Se não houver erros até aqui, salva no banco
                if (empty($erro)) {
                    try {
                        $sqlUpdate = "UPDATE usuario 
                                      SET nome = ?, email = ?, telefone = ?, datanascimento = ?, login = ?, senha = ? 
                                      WHERE idusuario = ?";
                        $stmtUpdate = $conn->prepare($sqlUpdate);
                        $stmtUpdate->execute([$nome, $email, $telefone, $datanascimento, $login, $senhaHashFinal, $idusuario]);

                        // Atualiza a sessão caso o nome tenha mudado (para refletir na sidebar dinamicamente)
                        $_SESSION['usuario'] = $nome;

                        $mensagem = 'Perfil atualizado com sucesso!';
                    } catch (PDOException $e) {
                        $erro = 'Erro ao atualizar dados no banco: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

/* =========================================================
   BUSCA OS DADOS ATUAIS DO USUÁRIO LOGADO
========================================================= */
$sqlUser = "SELECT nome, datanascimento, login, telefone, email, isadm FROM usuario WHERE idusuario = ? LIMIT 1";
$stmtUser = $conn->prepare($sqlUser);
$stmtUser->execute([$idusuario]);
$usuario = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header('Location: logout.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - PETEQUINHA</title>
        <link rel="shortcut icon" href="../ASSETS/IMG/icone_navegador_ptqa.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="../ASSETS/CSS/styledashboard.css">
</head>

<body>

    <div class="main-wrapper">

        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">

            <div class="page-header">
                <div>
                    <h1 class="page-title">Meu Perfil</h1>
                    <p class="page-subtitle">Gerencie suas informações cadastrais e segurança da conta.</p>
                </div>
            </div>

            <div class="page-card">

                <?php if (!empty($mensagem)): ?>
                    <div class="alert alert-success" style="background: var(--success-bg); color: var(--success-text); padding: 12px var(--radius); border-radius: 8px; margin-bottom: 20px; font-weight: 500;">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($mensagem) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($erro)): ?>
                    <div class="alert alert-danger" style="background: var(--danger-bg); color: var(--danger); padding: 12px var(--radius); border-radius: 8px; margin-bottom: 20px; font-weight: 500;">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($erro) ?>
                    </div>
                <?php endif; ?>

                <form action="userprofile.php" method="POST" autocomplete="off" id="profileForm">

                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 24px;">

                        <div class="form-group">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--text);">Nome Completo *</label>
                            <input type="text" name="nome" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px;" value="<?= htmlspecialchars($usuario['nome']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--text);">Data de Nascimento *</label>
                            <input type="date" name="datanascimento" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px;" value="<?= htmlspecialchars($usuario['datanascimento']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--text);">E-mail</label>
                            <input type="email" name="email" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px;" value="<?= htmlspecialchars($usuario['email'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--text);">Telefone</label>
                            <input type="text" name="telefone" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px;" value="<?= htmlspecialchars($usuario['telefone'] ?? '') ?>" placeholder="(00) 00000-0000">
                        </div>

                        <div class="form-group">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--text);">Login de Acesso *</label>
                            <input type="text" name="login" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px;" value="<?= htmlspecialchars($usuario['login']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--muted);">Tipo de Usuário</label>
                            <input type="text" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px; background: #ECEFF4; cursor: not-allowed; color: var(--muted);" value="<?= $usuario['isadm'] == 1 ? 'Administrador' : 'Usuário Comum' ?>" disabled>
                        </div>

                    </div>

                    <div style="border-top: 1px solid var(--border); padding-top: 20px; margin-top: 20px;">
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text); margin-bottom: 4px;"><i class="fas fa-lock"></i> Alterar Senha</h3>
                        <p style="font-size: 0.85rem; color: var(--muted); margin-bottom: 16px;">Deixe os campos abaixo em branco caso não queira alterar sua senha atual.</p>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">

                            <div class="form-group">
                                <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--text);">Senha Atual</label>
                                <input type="password" name="senha_atual" id="senha_atual" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px;" placeholder="Digite a senha atual">
                            </div>

                            <div class="form-group">
                                <label class="form-label" style="font-weight: 600; margin-bottom: 6px; display: block; color: var(--text);">Nova Senha</label>
                                <input type="password" name="nova_senha" id="nova_senha" class="custom-input" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; height: 44px;" placeholder="Mínimo 8 caracteres, maiúsculas e símbolos">

                                <div id="password-strength-container" style="display: none; margin-top: 8px;">
                                    <div style="background: #E5E7EB; border-radius: 4px; height: 6px; width: 100%; overflow: hidden;">
                                        <div id="strength-bar" style="height: 100%; width: 0%; transition: width 0.3s ease, background-color 0.3s ease;"></div>
                                    </div>
                                    <small id="strength-text" style="display: block; font-weight: 600; margin-top: 4px; font-size: 0.8rem; color: var(--muted);"></small>

                                    <ul id="requirements-list" style="list-style: none; padding: 0; margin: 8px 0 0 0; font-size: 0.78rem; color: var(--muted);">
                                        <li id="req-length"><i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 5px;"></i> Pelo menos 8 caracteres</li>
                                        <li id="req-case"><i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 5px;"></i> Letras maiúsculas e minúsculas</li>
                                        <li id="req-number"><i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 5px;"></i> Pelo menos um número</li>
                                        <li id="req-symbol"><i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 5px;"></i> Pelo menos um símbolo (ex: @, #, $, !)</li>
                                    </ul>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div style="margin-top: 30px; display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn-custom" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; border: none; padding: 10px 24px; border-radius: 10px; background: var(--primary); color: #fff;">
                            <i class="fas fa-save"></i> Salvar Alterações
                        </button>
                    </div>

                </form>

            </div>

        </main>

    </div>

    <script src="includes/sidebar.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const novaSenhaInput = document.getElementById('nova_senha');
            const container = document.getElementById('password-strength-container');
            const bar = document.getElementById('strength-bar');
            const text = document.getElementById('strength-text');

            const reqLength = document.getElementById('req-length');
            const reqCase = document.getElementById('req-case');
            const reqNumber = document.getElementById('req-number');
            const reqSymbol = document.getElementById('req-symbol');

            novaSenhaInput.addEventListener('input', function() {
                const val = novaSenhaInput.value;

                if (val === '') {
                    container.style.display = 'none';
                    return;
                }

                container.style.display = 'block';

                // Testes de RegEx para os critérios informados
                const hasLength = val.length >= 8;
                const hasCase = /[A-Z]/.test(val) && /[a-z]/.test(val);
                const hasNumber = /[0-9]/.test(val);
                const hasSymbol = /[^A-Za-z0-9]/.test(val);

                // Atualiza visualmente a lista de checagem dos requisitos
                updateRequirementUI(reqLength, hasLength);
                updateRequirementUI(reqCase, hasCase);
                updateRequirementUI(reqNumber, hasNumber);
                updateRequirementUI(reqSymbol, hasSymbol);

                // Contagem de pontuação de força (0 a 4)
                let score = 0;
                if (hasLength) score++;
                if (hasCase) score++;
                if (hasNumber) score++;
                if (hasSymbol) score++;

                // Define status, tamanho da barra e a cor com base no score
                if (score <= 1) {
                    bar.style.width = '25%';
                    bar.style.backgroundColor = '#DC2626'; // Vermelho (--danger)
                    text.textContent = 'Senha Fraca';
                    text.style.color = '#DC2626';
                } else if (score >= 2 && score <= 3) {
                    bar.style.width = '60%';
                    bar.style.backgroundColor = '#D97706'; // Amarelo/Laranja
                    text.textContent = 'Senha Média (Adicione letras maiúsculas ou símbolos)';
                    text.style.color = '#D97706';
                } else if (score === 4) {
                    bar.style.width = '100%';
                    bar.style.backgroundColor = '#027A48'; // Verde (--success-text)
                    text.textContent = 'Senha Forte e Segura!';
                    text.style.color = '#027A48';
                }
            });

            function updateRequirementUI(element, condition) {
                const icon = element.querySelector('i');
                if (condition) {
                    element.style.color = '#027A48';
                    icon.className = 'fas fa-check-circle';
                } else {
                    element.style.color = 'var(--muted)';
                    icon.className = 'fas fa-circle';
                }
            }

            // Impede o envio do formulário via HTML5 caso a pessoa tente salvar uma senha fraca incompleta
            document.getElementById('profileForm').addEventListener('submit', function(e) {
                const val = novaSenhaInput.value;
                if (val !== '') {
                    const hasLength = val.length >= 8;
                    const hasCase = /[A-Z]/.test(val) && /[a-z]/.test(val);
                    const hasNumber = /[0-9]/.test(val);
                    const hasSymbol = /[^A-Za-z0-9]/.test(val);

                    if (!(hasLength && hasCase && hasNumber && hasSymbol)) {
                        e.preventDefault();
                        alert('A sua nova senha não cumpre todos os requisitos de segurança exigidos (Mínimo de 8 caracteres, maiúsculas, minúsculas, números e símbolos).');
                    }
                }
            });
        });
    </script>
</body>

</html>