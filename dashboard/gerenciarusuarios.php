<?php
require_once 'includes/auth.php';
require_once '../backend/conecta_bd.php';
$idusuario = (int) $_SESSION['idusuario'];
global $conn;

/* =========================================================
   TOKEN CSRF
========================================================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* =========================================================
   VERIFICA SE É ADM
========================================================= */
$query = "SELECT isadm FROM usuario WHERE idusuario = ? LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->execute([$idusuario]);
$usuarioAdm = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuarioAdm || (int)$usuarioAdm['isadm'] !== 1) {
    header('Location: painel.php');
    exit();
}

/* =========================================================
   MENSAGENS
========================================================= */
$mensagem = '';
$erro = '';

if (isset($_SESSION['mensagem_usuario'])) {
    $mensagem = $_SESSION['mensagem_usuario'];
    unset($_SESSION['mensagem_usuario']);
}

if (isset($_SESSION['erro_usuario'])) {
    $erro = $_SESSION['erro_usuario'];
    unset($_SESSION['erro_usuario']);
}

/* =========================================================
   APAGAR USUÁRIO (POST)
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_usuario'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Token CSRF inválido.');
    }

    $idDelete = filter_input(INPUT_POST, 'idusuario_delete', FILTER_VALIDATE_INT);

    if (!$idDelete || $idDelete <= 0) {
        $_SESSION['erro_usuario'] = 'Usuário inválido.';
        header('Location: gerenciarusuarios.php');
        exit();
    }

    if ($idDelete === $idusuario) {
        $_SESSION['erro_usuario'] = 'Você não pode apagar seu próprio usuário.';
        header('Location: gerenciarusuarios.php');
        exit();
    }

    $sqlVerifica = "SELECT idusuario FROM usuario WHERE idusuario = ? LIMIT 1";
    $stmtVerifica = $conn->prepare($sqlVerifica);
    $stmtVerifica->execute([$idDelete]);

    if (!$stmtVerifica->fetch()) {
        $_SESSION['erro_usuario'] = 'Usuário não encontrado.';
        header('Location: gerenciarusuarios.php');
        exit();
    }

    $sqlDelete = "DELETE FROM usuario WHERE idusuario = ? LIMIT 1";
    $stmtDelete = $conn->prepare($sqlDelete);

    if ($stmtDelete->execute([$idDelete])) {
        $_SESSION['mensagem_usuario'] = 'Usuário removido com sucesso.';
    } else {
        $_SESSION['erro_usuario'] = 'Erro ao remover usuário.';
    }

    header('Location: gerenciarusuarios.php');
    exit();
}

/* =========================================================
   EDITAR USUÁRIO
========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_usuario'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Token CSRF inválido.');
    }

    $idEditar = filter_input(INPUT_POST, 'idusuario', FILTER_VALIDATE_INT);
    $nome = preg_replace('/\s+/', ' ', trim($_POST['nome'] ?? ''));
    $login = trim($_POST['login'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $datanascimento = trim($_POST['datanascimento'] ?? '');
    $isadm = isset($_POST['isadm']) ? 1 : 0;

    if (!$idEditar || $idEditar <= 0) {
        $erro = 'Usuário inválido.';
    } elseif (mb_strlen($nome) < 3) {
        $erro = 'Nome inválido.';
    } elseif (mb_strlen($login) < 3) {
        $erro = 'Login inválido.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'E-mail inválido.';
    }

    if (empty($erro)) {
        $sqlUpdate = "UPDATE usuario SET nome = ?, login = ?, telefone = ?, email = ?, datanascimento = ?, isadm = ? WHERE idusuario = ? LIMIT 1";
        $stmtUpdate = $conn->prepare($sqlUpdate);

        if ($stmtUpdate->execute([$nome, $login, $telefone, $email, $datanascimento, $isadm, $idEditar])) {
            $_SESSION['mensagem_usuario'] = 'Usuário atualizado com sucesso.';
        } else {
            $_SESSION['erro_usuario'] = 'Erro ao atualizar usuário.';
        }
        header('Location: gerenciarusuarios.php');
        exit();
    }
}

/* =========================================================
   BUSCAR USUÁRIOS
========================================================= */
$queryUsuarios = "SELECT idusuario, nome, datanascimento, login, telefone, email, isadm FROM usuario ORDER BY nome ASC";
$resultUsuarios = $conn->query($queryUsuarios);
$usuarios = $resultUsuarios->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../ASSETS/CSS/styledashboard.css">
    <link rel="shortcut icon" href="../ASSETS/IMG/icone_navegador_ptqa.png" type="image/x-icon">

    <style>
        .topbar-mobile-fix {
            display: none;
            background: var(--card);
            padding: 15px 20px;
            border-bottom: 1px solid var(--border);
            align-items: center;
            gap: 15px;
        }
        .menu-toggle-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text);
            cursor: pointer;
        }
        @media (max-width: 992px) {
            .topbar-mobile-fix { display: flex; }
            .sidebar-toggle-btn { display: none; } /* Esconde o botão original no mobile */
        }
    </style>
</head>

<body>

    <div class="dashboard-wrapper">

        <?php include 'includes/sidebar.php'; ?>

        <div class="main-wrapper">

            <div class="topbar-mobile-fix">
                <button class="menu-toggle-btn" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 style="font-size: 1.2rem; margin: 0; font-weight: 700; color: var(--text);">PETEQUINHA</h2>
            </div>

            <main class="main-content">

                <div class="page-card">

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
                        <h1 class="page-title mb-3 mb-sm-0">
                            <i class="fas fa-users-cog mr-2"></i>
                            Gerenciar Usuários
                        </h1>
                    </div>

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

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Nascimento</th>
                                    <th>Login</th>
                                    <th>Telefone</th>
                                    <th>Email</th>
                                    <th>Tipo</th>
                                    <th width="200" class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <tr>
                                        <td class="font-weight-bold" style="color: #2D3748;">
                                            <?= htmlspecialchars($usuario['nome']) ?>
                                        </td>
                                        <td><?= htmlspecialchars((new DateTime($usuario['datanascimento']))->format('d/m/Y')) ?></td>
                                        <td><?= htmlspecialchars($usuario['login']) ?></td>
                                        <td><?= htmlspecialchars($usuario['telefone']) ?></td>
                                        <td><?= htmlspecialchars($usuario['email']) ?></td>
                                        <td>
                                            <?php if ($usuario['isadm']): ?>
                                                <span class="badge-adm">ADM</span>
                                            <?php else: ?>
                                                <span class="badge-user">Usuário</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button class="btn-action-table btn-edit mr-1" data-toggle="modal" data-target="#editModal<?= $usuario['idusuario'] ?>" title="Editar Usuário" type="button">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" style="display:inline-block;" onsubmit="return confirm('Deseja realmente apagar este usuário?')">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="idusuario_delete" value="<?= (int)$usuario['idusuario'] ?>">
                                                <button type="submit" name="delete_usuario" class="btn-action-table btn-delete" title="Excluir Usuário">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>

            </main>

        </div>

    </div>

    <?php foreach ($usuarios as $usuario): ?>
        <div class="modal fade" id="editModal<?= $usuario['idusuario'] ?>" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <i class="fas fa-user-edit mr-2"></i>
                                Editar Usuário
                            </h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fechar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="idusuario" value="<?= (int)$usuario['idusuario'] ?>">
                            <div class="form-group">
                                <label>Nome Completo</label>
                                <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($usuario['nome']) ?>" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Username / Login</label>
                                    <input type="text" name="login" class="form-control" value="<?= htmlspecialchars($usuario['login']) ?>" required>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Telefone</label>
                                    <input type="text" name="telefone" class="form-control" value="<?= htmlspecialchars($usuario['telefone']) ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>E-mail</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($usuario['email']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Data de Nascimento</label>
                                <input type="date" name="datanascimento" class="form-control" value="<?= htmlspecialchars($usuario['datanascimento']) ?>" required>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="isadm" class="form-check-input" id="adm<?= $usuario['idusuario'] ?>" <?= $usuario['isadm'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="adm<?= $usuario['idusuario'] ?>">Definir este usuário como Administrador</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" style="border-radius: 10px; font-weight:600;" data-dismiss="modal">Cancelar</button>
                            <button type="submit" name="editar_usuario" class="btn btn-custom btn-edit m-0">Salvar Alterações</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="includes/sidebar.js"></script>

</body>
</html>