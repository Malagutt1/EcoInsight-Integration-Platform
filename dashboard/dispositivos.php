<?php
require_once 'includes/auth.php';
require_once '../backend/conecta_bd.php';

$idusuario = (int) $_SESSION['idusuario'];
global $conn;

/* =========================================================
   VERIFICA ADMIN
========================================================= */

$sqlAdm = "
    SELECT
        idusuario,
        nome,
        isadm
    FROM usuario
    WHERE idusuario = ?
    LIMIT 1
";

$stmtAdm = $conn->prepare($sqlAdm);
$stmtAdm->execute([$idusuario]);

$usuarioLogado = $stmtAdm->fetch(PDO::FETCH_ASSOC);

if (
    !$usuarioLogado ||
    (int)$usuarioLogado['isadm'] !== 1
) {
    header('Location: painel.php');
    exit();
}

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
   EDITAR DISPOSITIVO
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['editar_dispositivo'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $macOriginal = strtoupper(trim($_POST['mac_original'] ?? ''));
    $nome = trim($_POST['nome'] ?? '');
    $local = trim($_POST['local'] ?? '');
    $manual = isset($_POST['manual']) ? 1 : 0;
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    $nome = preg_replace('/\s+/', ' ', $nome);

    if (
        !preg_match(
            '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
            $macOriginal
        )
    ) {
        $erro = 'MAC inválido.';
    } elseif (empty($nome)) {
        $erro = 'Digite um nome válido.';
    } elseif (mb_strlen($nome) < 3 || mb_strlen($nome) > 25) {
        $erro = 'Nome inválido.';
    } elseif (!in_array($local, ['fixo', 'movel'])) {
        $erro = 'Tipo inválido.';
    } else {

        $sqlUpdate = "
            UPDATE macptqa
            SET
                nome = ?,
                ativo = ?,
                local = ?,
                manual = ?
            WHERE idmacptqa = ?
            LIMIT 1
        ";

        $stmtUpdate = $conn->prepare($sqlUpdate);

        if (
            $stmtUpdate->execute([
                $nome,
                $ativo,
                $local,
                $manual,
                $macOriginal
            ])
        ) {

            $_SESSION['mensagem_sucesso'] = 'Dispositivo atualizado com sucesso.';

            header('Location: dispositivos.php');
            exit();
        } else {
            $erro = 'Erro ao atualizar dispositivo.';
        }
    }
}

/* =========================================================
   EXCLUIR DISPOSITIVO
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_dispositivo'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $macDelete = trim($_POST['idmacptqa'] ?? '');

    if (
        !preg_match(
            '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
            $macDelete
        )
    ) {
        $erro = 'MAC inválido.';
    } else {

        $sqlVerifica = "
            SELECT idmacptqa
            FROM macptqa
            WHERE idmacptqa = ?
            LIMIT 1
        ";

        $stmtVerifica = $conn->prepare($sqlVerifica);
        $stmtVerifica->execute([$macDelete]);

        if (!$stmtVerifica->fetch()) {
            $erro = 'Dispositivo não encontrado.';
        } else {

            $sqlDelete = "
                DELETE FROM macptqa
                WHERE idmacptqa = ?
                LIMIT 1
            ";

            $stmtDelete = $conn->prepare($sqlDelete);

            if ($stmtDelete->execute([$macDelete])) {

                $_SESSION['mensagem_sucesso'] = 'Dispositivo removido com sucesso.';

                header('Location: dispositivos.php');
                exit();
            } else {
                $erro = 'Erro ao remover dispositivo.';
            }
        }
    }
}

/* =========================================================
   CADASTRAR DISPOSITIVO
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['cadastrar_dispositivo'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $mac = strtoupper(trim($_POST['idmacptqa'] ?? ''));
    $nome = trim($_POST['nome'] ?? '');
    $local = trim($_POST['local'] ?? '');
    $manual = isset($_POST['manual']) ? 1 : 0;

    $nome = preg_replace('/\s+/', ' ', $nome);

    if (
        !preg_match(
            '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
            $mac
        )
    ) {
        $erro = 'MAC Address inválido.';
    } elseif (empty($nome)) {
        $erro = 'Digite um nome para o dispositivo.';
    } elseif (mb_strlen($nome) < 3) {
        $erro = 'O nome deve ter no mínimo 3 caracteres.';
    } elseif (mb_strlen($nome) > 25) {
        $erro = 'O nome ultrapassa o limite permitido.';
    } elseif (!in_array($local, ['fixo', 'movel'])) {
        $erro = 'Tipo de local inválido.';
    } else {

        $sqlExiste = "
            SELECT idmacptqa
            FROM macptqa
            WHERE idmacptqa = ?
            LIMIT 1
        ";

        $stmtExiste = $conn->prepare($sqlExiste);
        $stmtExiste->execute([$mac]);

        if ($stmtExiste->fetch()) {
            $erro = 'Já existe um dispositivo com este MAC.';
        } else {

            $sqlInsert = "
                INSERT INTO macptqa
                (
                    idmacptqa,
                    nome,
                    ativo,
                    local,
                    manual
                )
                VALUES
                (
                    ?,
                    ?,
                    1,
                    ?,
                    ?
                )
            ";

            $stmtInsert = $conn->prepare($sqlInsert);

            if (
                $stmtInsert->execute([
                    $mac,
                    $nome,
                    $local,
                    $manual
                ])
            ) {

                $_SESSION['mensagem_sucesso'] = 'Dispositivo cadastrado com sucesso.';

                header('Location: dispositivos.php');
                exit();
            } else {
                $erro = 'Erro ao cadastrar dispositivo.';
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

/* =========================================================
   BUSCA DISPOSITIVOS
========================================================= */

$sqlDispositivos = "
    SELECT
        idmacptqa,
        nome,
        ativo,
        local,
        manual
    FROM macptqa
    ORDER BY nome ASC
";

$stmtDispositivos = $conn->query($sqlDispositivos);

/* =========================================================
   CONTADORES
========================================================= */

$sqlStats = "
    SELECT
        COUNT(*) AS total,
        SUM(ativo = 1) AS ativos,
        SUM(local = 'movel') AS moveis,
        SUM(local = 'fixo') AS fixos
    FROM macptqa
";

$stmtStats = $conn->query($sqlStats);
$stats = $stmtStats->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispositivos</title>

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
            .sidebar-toggle-btn { display: none; }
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

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1 class="page-title">
                                <i class="fas fa-microchip mr-2"></i>
                                Dispositivos
                            </h1>
                            <p class="text-muted mt-2 mb-0">
                                Cadastro e gerenciamento dos MEC/PTQA.
                            </p>
                        </div>
                    </div>

                    <div class="card-grid mb-4">
                        <div class="dashboard-card">
                            <div class="card-icon"><i class="fas fa-server"></i></div>
                            <div>
                                <h3>Total</h3>
                                <p><?= (int)$stats['total'] ?></p>
                            </div>
                        </div>

                        <div class="dashboard-card">
                            <div class="card-icon"><i class="fas fa-check-circle"></i></div>
                            <div>
                                <h3>Ativos</h3>
                                <p><?= (int)$stats['ativos'] ?></p>
                            </div>
                        </div>

                        <div class="dashboard-card">
                            <div class="card-icon"><i class="fas fa-truck"></i></div>
                            <div>
                                <h3>Móveis</h3>
                                <p><?= (int)$stats['moveis'] ?></p>
                            </div>
                        </div>

                        <div class="dashboard-card">
                            <div class="card-icon"><i class="fas fa-map-pin"></i></div>
                            <div>
                                <h3>Fixos</h3>
                                <p><?= (int)$stats['fixos'] ?></p>
                            </div>
                        </div>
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

                    <div class="local-card mb-4">
                        <div class="card-header-local">
                            <h2 style="font-size: 1.15rem; font-weight: 600;">
                                <i class="fas fa-plus-circle mr-1"></i>
                                Novo Dispositivo
                            </h2>
                        </div>

                        <form method="POST" autocomplete="off" class="mt-3">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>MAC Address</label>
                                    <input type="text" name="idmacptqa" class="form-control" maxlength="17" required placeholder="AA:BB:CC:DD:EE:FF" spellcheck="false">
                                </div>

                                <div class="form-group col-md-6">
                                    <label>Nome do Dispositivo</label>
                                    <input type="text" name="nome" class="form-control" maxlength="25" required placeholder="Ex: Placa PETQUINHA" spellcheck="false">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Tipo</label>
                                    <select name="local" class="form-control" required>
                                        <option value="movel">Móvel</option>
                                        <option value="fixo">Fixo</option>
                                    </select>
                                </div>

                                <div class="form-group col-md-6">
                                    <label>Modo</label>
                                    <div class="form-check mt-2">
                                        <input type="checkbox" name="manual" class="form-check-input" id="manual">
                                        <label class="form-check-label" for="manual">
                                            Controle Manual
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="cadastrar_dispositivo" class="btn btn-custom mt-2">
                                <i class="fas fa-save mr-2"></i>
                                Cadastrar Dispositivo
                            </button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>MAC Address</th>
                                    <th>Nome</th>
                                    <th>Tipo</th>
                                    <th>Modo</th>
                                    <th>Status</th>
                                    <th width="170" class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($stmtDispositivos->rowCount() > 0): ?>
                                    <?php while ($disp = $stmtDispositivos->fetch(PDO::FETCH_ASSOC)): ?>
                                        <tr>
                                            <td class="font-weight-bold">
                                                <?= htmlspecialchars($disp['idmacptqa']) ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($disp['nome']) ?>
                                            </td>
                                            <td>
                                                <?php if ($disp['local'] === 'movel'): ?>
                                                    <span class="badge-adm">Móvel</span>
                                                <?php else: ?>
                                                    <span class="badge-user">Fixo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((int)$disp['manual'] === 1): ?>
                                                    <span class="badge-adm">Manual</span>
                                                <?php else: ?>
                                                    <span class="badge-user">Automático</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((int)$disp['ativo'] === 1): ?>
                                                    <span class="badge-adm">Ativo</span>
                                                <?php else: ?>
                                                    <span class="badge-user">Inativo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn-action-table btn-edit mr-1" data-toggle="modal" data-target="#editModal<?= md5($disp['idmacptqa']) ?>" title="Editar Dispositivo">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                <form method="POST" style="display:inline-block;" onsubmit="return confirm('Deseja realmente excluir este dispositivo?')">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="idmacptqa" value="<?= htmlspecialchars($disp['idmacptqa']) ?>">
                                                    <button type="submit" name="delete_dispositivo" class="btn-action-table btn-delete" title="Excluir Dispositivo">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>

                                        <div class="modal fade" id="editModal<?= md5($disp['idmacptqa']) ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <form method="POST">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                        <input type="hidden" name="mac_original" value="<?= htmlspecialchars($disp['idmacptqa']) ?>">

                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Editar Dispositivo</h5>
                                                            <button type="button" class="close" data-dismiss="modal">
                                                                <span>&times;</span>
                                                            </button>
                                                        </div>

                                                        <div class="modal-body text-left">
                                                            <div class="form-group">
                                                                <label>MAC Address</label>
                                                                <input type="text" class="form-control" value="<?= htmlspecialchars($disp['idmacptqa']) ?>" disabled>
                                                            </div>

                                                            <div class="form-group">
                                                                <label>Nome</label>
                                                                <input type="text" name="nome" class="form-control" maxlength="25" required value="<?= htmlspecialchars($disp['nome']) ?>">
                                                            </div>

                                                            <div class="form-group">
                                                                <label>Tipo</label>
                                                                <select name="local" class="form-control">
                                                                    <option value="movel" <?= $disp['local'] === 'movel' ? 'selected' : '' ?>>Móvel</option>
                                                                    <option value="fixo" <?= $disp['local'] === 'fixo' ? 'selected' : '' ?>>Fixo</option>
                                                                </select>
                                                            </div>

                                                            <div class="form-check mb-3">
                                                                <input type="checkbox" class="form-check-input" name="manual" id="manual<?= md5($disp['idmacptqa']) ?>" <?= (int)$disp['manual'] === 1 ? 'checked' : '' ?>>
                                                                <label class="form-check-label" for="manual<?= md5($disp['idmacptqa']) ?>">
                                                                    Controle Manual
                                                                </label>
                                                            </div>

                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input" name="ativo" id="ativo<?= md5($disp['idmacptqa']) ?>" <?= (int)$disp['ativo'] === 1 ? 'checked' : '' ?>>
                                                                <label class="form-check-label" for="ativo<?= md5($disp['idmacptqa']) ?>">
                                                                    Dispositivo Ativo
                                                                </label>
                                                            </div>
                                                        </div>

                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                                                            <button type="submit" name="editar_dispositivo" class="btn btn-custom">Salvar Alterações</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            Nenhum dispositivo cadastrado.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </main>

        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="includes/sidebar.js"></script>

</body>
</html>