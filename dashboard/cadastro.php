<?php
session_start();

require_once '../backend/conecta_bd.php';

global $conn;

/* =========================================================
   TOKEN CSRF
========================================================= */

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* =========================================================
   VARIÁVEIS
========================================================= */

$mensagem = '';
$erro = '';

/* =========================================================
   CADASTRAR USUÁRIO
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* =====================================================
       CSRF
    ===================================================== */

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {
        die('Token CSRF inválido.');
    }

    /* =====================================================
       DADOS
    ===================================================== */

    $nome = trim($_POST['nome'] ?? '');
    $datanascimento = trim($_POST['data_nascimento'] ?? '');
    $login = trim($_POST['login'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    /* REMOVE ESPAÇOS DUPLOS */

    $nome = preg_replace('/\s+/', ' ', $nome);
    $login = preg_replace('/\s+/', ' ', $login);

    /* =====================================================
       VALIDAÇÕES
    ===================================================== */

    if (empty($nome)) {

        $erro = 'Digite seu nome.';
    } elseif (mb_strlen($nome) < 3) {

        $erro = 'O nome deve possuir no mínimo 3 caracteres.';
    } elseif (mb_strlen($nome) > 100) {

        $erro = 'Nome muito grande.';
    } elseif (empty($datanascimento)) {

        $erro = 'Informe sua data de nascimento.';
    } elseif (empty($login)) {

        $erro = 'Digite um login.';
    } elseif (mb_strlen($login) < 3) {

        $erro = 'O login deve possuir no mínimo 3 caracteres.';
    } elseif (mb_strlen($login) > 30) {

        $erro = 'Login muito grande.';
    } elseif (
        !preg_match('/^[a-zA-Z0-9_.-]+$/', $login)
    ) {

        $erro = 'O login contém caracteres inválidos.';
    } elseif (empty($senha)) {

        $erro = 'Digite uma senha.';
    } elseif (mb_strlen($senha) < 6) {

        $erro = 'A senha deve possuir no mínimo 6 caracteres.';
    } elseif (
        !empty($email) &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $erro = 'E-mail inválido.';
    } else {

        /* =================================================
           VERIFICA LOGIN DUPLICADO
        ================================================= */

        $sqlExiste = "
            SELECT idusuario
            FROM usuario
            WHERE LOWER(login) = LOWER(?)
            LIMIT 1
        ";

        $stmtExiste = $conn->prepare($sqlExiste);
        $stmtExiste->execute([$login]);

        if ($stmtExiste->fetch()) {

            $erro = 'Já existe um usuário com este login.';
        } else {

            /* =============================================
               HASH DA SENHA
            ============================================= */

            $senhaHash = password_hash(
                $senha,
                PASSWORD_DEFAULT
            );

            /* =============================================
               INSERT
            ============================================= */

            $sqlInsert = "
                INSERT INTO usuario
                (
                    nome,
                    datanascimento,
                    login,
                    senha,
                    telefone,
                    email,
                    isadm
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    0
                )
            ";

            $stmtInsert = $conn->prepare($sqlInsert);

            if (
                $stmtInsert->execute([
                    $nome,
                    $datanascimento,
                    $login,
                    $senhaHash,
                    $telefone,
                    $email
                ])
            ) {

                $_SESSION['mensagem_sucesso'] =
                    'Usuário cadastrado com sucesso.';

                header('Location: index.php');
                exit();
            } else {

                $erro = 'Erro ao cadastrar usuário.';
            }
        }
    }
}

/* =========================================================
   MENSAGEM SUCESSO
========================================================= */

if (isset($_SESSION['mensagem_sucesso'])) {

    $mensagem = $_SESSION['mensagem_sucesso'];

    unset($_SESSION['mensagem_sucesso']);
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Cadastro</title>

    <link
        rel="stylesheet"
        href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="../ASSETS/CSS/styledashboard.css">

    <link
        rel="shortcut icon"
        href="../ASSETS/IMG/icone_navegador_ptqa.png"
        type="image/x-icon">

    <style>

        body {
            background: #F4F7FB;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }

        .register-wrapper {
            width: 100%;
            max-width: 850px;
        }

        .register-card {
            background: #FFFFFF;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.08);
        }

        .register-title {
            font-size: 2rem;
            font-weight: 800;
            color: #1E293B;
            margin-bottom: 10px;
        }

        .register-subtitle {
            color: #64748B;
            margin-bottom: 35px;
        }

        .form-control {
            border-radius: 12px;
            height: 50px;
        }

        .btn-register {
            border: none;
            border-radius: 12px;
            padding: 14px 20px;
            font-weight: 700;
            font-size: 1rem;
            width: 100%;
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #64748B;
        }

        .login-link a {
            font-weight: 700;
            text-decoration: none;
        }

        @media (max-width: 768px) {

            .register-card {
                padding: 30px 20px;
            }

            .register-title {
                font-size: 1.6rem;
            }

        }

    </style>

</head>

<body>

    <div class="register-wrapper">

        <div class="register-card">

            <div class="text-center mb-4">

                <h1 class="register-title">
                    <i class="fas fa-user-plus mr-2"></i>
                    Criar Conta
                </h1>

                <p class="register-subtitle">
                    Faça seu cadastro para acessar o sistema.
                </p>

            </div>

            <!-- ALERTAS -->

            <?php if (!empty($mensagem)): ?>

                <div class="alert alert-success">
                    <?= htmlspecialchars($mensagem) ?>
                </div>

            <?php endif; ?>

            <?php if (!empty($erro)): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($erro) ?>
                </div>

            <?php endif; ?>

            <!-- FORM -->

            <form
                method="POST"
                autocomplete="off">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <div class="form-row">

                    <div class="form-group col-md-8">

                        <label>Nome Completo</label>

                        <input
                            type="text"
                            name="nome"
                            class="form-control"
                            maxlength="100"
                            required
                            autocomplete="off"
                            spellcheck="false"
                            placeholder="Digite seu nome completo">

                    </div>

                    <div class="form-group col-md-4">

                        <label>Data de Nascimento</label>

                        <input
                            type="date"
                            name="data_nascimento"
                            class="form-control"
                            required>

                    </div>

                </div>

                <div class="form-row">

                    <div class="form-group col-md-6">

                        <label>Login</label>

                        <input
                            type="text"
                            name="login"
                            class="form-control"
                            maxlength="30"
                            required
                            autocomplete="off"
                            spellcheck="false"
                            placeholder="Digite seu login">

                    </div>

                    <div class="form-group col-md-6">

                        <label>Senha</label>

                        <input
                            type="password"
                            name="senha"
                            class="form-control"
                            minlength="6"
                            required
                            placeholder="Digite sua senha">

                    </div>

                </div>

                <div class="form-row">

                    <div class="form-group col-md-6">

                        <label>Telefone</label>

                        <input
                            type="text"
                            name="telefone"
                            id="telefone"
                            class="form-control"
                            maxlength="15"
                            autocomplete="off"
                            placeholder="(00) 00000-0000">

                    </div>

                    <div class="form-group col-md-6">

                        <label>E-mail</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            maxlength="120"
                            autocomplete="off"
                            placeholder="email@exemplo.com">

                    </div>

                </div>

                <button
                    type="submit"
                    class="btn btn-custom btn-register mt-2">

                    <i class="fas fa-save mr-2"></i>
                    Criar Conta

                </button>

            </form>

            <div class="login-link">

                Já possui uma conta?
                <a href="index.php">
                    Fazer Login
                </a>

            </div>

        </div>

    </div>

    <!-- JS -->

    <script>

        const telefoneInput =
            document.getElementById('telefone');

        telefoneInput.addEventListener(
            'input',
            function (e) {

                let value =
                    e.target.value.replace(/\D/g, '');

                value = value.substring(0, 11);

                if (value.length > 0) {

                    value =
                        '(' +
                        value.substring(0, 2) +
                        ') ' +
                        value.substring(2);

                }

                if (value.length > 10) {

                    value =
                        value.substring(0, 10) +
                        '-' +
                        value.substring(10);

                }

                e.target.value = value;

            }
        );

    </script>

</body>

</html>