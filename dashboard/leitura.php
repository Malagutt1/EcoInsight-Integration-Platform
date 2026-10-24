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
   EXCLUIR LEITURA
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_leitura'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $idDelete = filter_input(
        INPUT_POST,
        'idorigem',
        FILTER_VALIDATE_INT
    );

    if (!$idDelete || $idDelete <= 0) {
        $erro = 'Leitura inválida.';
    } else {

        $sqlDelete = "
            DELETE FROM origen
            WHERE idorigem = ?
            LIMIT 1
        ";

        $stmtDelete = $conn->prepare($sqlDelete);

        if ($stmtDelete->execute([$idDelete])) {
            $_SESSION['mensagem_sucesso'] = 'Leitura removida com sucesso.';
            header('Location: leitura.php');
            exit();
        } else {
            $erro = 'Erro ao remover leitura.';
        }
    }
}

/* =========================================================
   EDITAR LEITURA
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['editar_leitura'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $idorigem = filter_input(
        INPUT_POST,
        'idorigem',
        FILTER_VALIDATE_INT
    );

    $mac = strtoupper(trim($_POST['macptqa'] ?? ''));
    $localidade = filter_input(
        INPUT_POST,
        'localidade',
        FILTER_VALIDATE_INT
    );

    $nome = trim($_POST['nome'] ?? '');
    $datainicial = $_POST['datainicial'] ?? null;
    $datafinal = $_POST['datafinal'] ?? null;

    $nome = preg_replace('/\s+/', ' ', $nome);

    if (
        !$idorigem ||
        !preg_match(
            '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
            $mac
        )
    ) {
        $erro = 'Dados inválidos.';
    } elseif (!$localidade) {
        $erro = 'Selecione uma localidade.';
    } elseif (empty($nome)) {
        $erro = 'Digite um nome válido.';
    } else {

        $sqlUpdate = "
            UPDATE origem
            SET
                macptqaptqa_idmacptqa = ?,
                localidade_idlocalidade = ?,
                nome = ?,
                datainicial = ?,
                datafinal = ?
            WHERE idorigem = ?
            LIMIT 1
        ";

        $stmtUpdate = $conn->prepare($sqlUpdate);

        if (
            $stmtUpdate->execute([
                $mac,
                $localidade,
                $nome,
                $datainicial ?: null,
                $datafinal ?: null,
                $idorigem
            ])
        ) {
            $_SESSION['mensagem_sucesso'] = 'Leitura atualizada com sucesso.';
            header('Location: leitura.php');
            exit();
        } else {
            $erro = 'Erro ao atualizar leitura.';
        }
    }
}

/* =========================================================
   CADASTRAR LEITURA
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['cadastrar_leitura'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $mac = strtoupper(trim($_POST['macptqa'] ?? ''));
    $localidade = filter_input(
        INPUT_POST,
        'localidade',
        FILTER_VALIDATE_INT
    );

    $nome = trim($_POST['nome'] ?? '');
    $datainicial = $_POST['datainicial'] ?? null;
    $datafinal = $_POST['datafinal'] ?? null;

    $nome = preg_replace('/\s+/', ' ', $nome);

    if (
        !preg_match(
            '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
            $mac
        )
    ) {
        $erro = 'MAC inválido.';
    } elseif (!$localidade) {
        $erro = 'Selecione uma localidade.';
    } elseif (empty($nome)) {
        $erro = 'Digite um nome válido.';
    } else {

        $sqlInsert = "
            INSERT INTO origem
            (
                macptqaptqa_idmacptqa,
                localidade_idlocalidade,
                nome,
                datainicial,
                datafinal
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?
            )
        ";

        $stmtInsert = $conn->prepare($sqlInsert);

        if (
            $stmtInsert->execute([
                $mac,
                $localidade,
                $nome,
                $datainicial ?: null,
                $datafinal ?: null
            ])
        ) {
            $_SESSION['mensagem_sucesso'] = 'Leitura cadastrada com sucesso.';
            header('Location: leitura.php');
            exit();
        } else {
            $erro = 'Erro ao cadastrar leitura.';
        }
    }
}

/* =========================================================
   MENSAGENS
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
        nome
    FROM macptqa
    WHERE ativo = 1
    ORDER BY nome ASC
";

$stmtDispositivos = $conn->query($sqlDispositivos);

/* =========================================================
   BUSCA LOCALIDADES
========================================================= */

$sqlLocalidades = "
    SELECT
        idlocalidade,
        nome
    FROM localidade
    ORDER BY nome ASC
";

$stmtLocalidades = $conn->query($sqlLocalidades);
$localidades = $stmtLocalidades->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   BUSCA LEITURAS
========================================================= */

$sqlLeituras = "
    SELECT
        o.idorigem,
        o.nome,
        o.datainicial,
        o.datafinal,
        o.macptqaptqa_idmacptqa,
        o.localidade_idlocalidade,
        m.nome AS dispositivo_nome,
        l.nome AS localidade_nome
    FROM origem o
    INNER JOIN macptqa m
        ON m.idmacptqa = o.macptqaptqa_idmacptqa
    INNER JOIN localidade l
        ON l.idlocalidade = o.localidade_idlocalidade
    ORDER BY o.idorigem DESC
";

$stmtLeituras = $conn->query($sqlLeituras);

/* =========================================================
   STATS
========================================================= */

$sqlStats = "
    SELECT
        COUNT(*) AS total,
        SUM(datafinal IS NULL) AS ativas,
        SUM(datafinal IS NOT NULL) AS finalizadas
    FROM origem
";

$stmtStats = $conn->query($sqlStats);
$stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leituras</title>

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
                                <i class="fas fa-chart-line mr-2"></i>
                                Leituras
                            </h1>
                            <p class="text-muted mt-2 mb-0">
                                Vincule dispositivos MEC/PTQA às localidades.
                            </p>
                        </div>
                    </div>

                    <div class="card-grid mb-4">
                        <div class="dashboard-card small-card">
                            <div class="card-icon"><i class="fas fa-database"></i></div>
                            <div>
                                <h3>Total</h3>
                                <p><?= (int)$stats['total'] ?></p>
                            </div>
                        </div>

                        <div class="dashboard-card small-card">
                            <div class="card-icon"><i class="fas fa-play-circle"></i></div>
                            <div>
                                <h3>Ativas</h3>
                                <p><?= (int)$stats['ativas'] ?></p>
                            </div>
                        </div>

                        <div class="dashboard-card small-card">
                            <div class="card-icon"><i class="fas fa-stop-circle"></i></div>
                            <div>
                                <h3>Finalizadas</h3>
                                <p><?= (int)$stats['finalizadas'] ?></p>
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
                                Nova Leitura
                            </h2>
                        </div>

                        <form method="POST" autocomplete="off" class="mt-3">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label>Dispositivo</label>
                                    <select name="macptqa" class="form-control" required>
                                        <option value="">Selecione</option>
                                        <?php
                                        $stmtDispositivos->execute();
                                        while ($disp = $stmtDispositivos->fetch(PDO::FETCH_ASSOC)):
                                        ?>
                                            <option value="<?= htmlspecialchars($disp['idmacptqa']) ?>">
                                                <?= htmlspecialchars($disp['nome']) ?> - <?= htmlspecialchars($disp['idmacptqa']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>

                                <div class="form-group col-md-6">
                                    <label>Localidade</label>
                                    <select name="localidade" class="form-control" required>
                                        <option value="">Selecione</option>
                                        <?php foreach ($localidades as $local): ?>
                                            <option value="<?= (int)$local['idlocalidade'] ?>">
                                                <?= htmlspecialchars($local['nome']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label>Nome da Leitura</label>
                                    <input type="text" name="nome" class="form-control" required maxlength="100" placeholder="Ex: Sala F52" spellcheck="false">
                                </div>

                                <div class="form-group col-md-4">
                                    <label>Data Inicial</label>
                                    <input type="date" name="datainicial" class="form-control">
                                </div>

                                <div class="form-group col-md-4">
                                    <label>Data Final</label>
                                    <input type="date" name="datafinal" class="form-control">
                                </div>
                            </div>

                            <button type="submit" name="cadastrar_leitura" class="btn btn-custom mt-2">
                                <i class="fas fa-save mr-2"></i>
                                Cadastrar Leitura
                            </button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome</th>
                                    <th>Dispositivo</th>
                                    <th>Localidade</th>
                                    <th>Início</th>
                                    <th>Fim</th>
                                    <th width="170" class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($stmtLeituras->rowCount() > 0): ?>
                                    <?php while ($leitura = $stmtLeituras->fetch(PDO::FETCH_ASSOC)): ?>
                                        <tr>
                                            <td>#<?= (int)$leitura['idorigem'] ?></td>
                                            <td class="font-weight-bold"><?= htmlspecialchars($leitura['nome']) ?></td>
                                            <td><?= htmlspecialchars($leitura['dispositivo_nome']) ?></td>
                                            <td><?= htmlspecialchars($leitura['localidade_nome']) ?></td>
                                            <td>
                                                <?= !empty($leitura['datainicial']) ? date('d/m/Y', strtotime($leitura['datainicial'])) : '-' ?>
                                            </td>
                                            <td>
                                                <?= !empty($leitura['datafinal']) ? date('d/m/Y', strtotime($leitura['datafinal'])) : '<span class="badge-adm">Ativa</span>' ?>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn-action-table btn-edit mr-1" data-toggle="modal" data-target="#editModal<?= $leitura['idorigem'] ?>" title="Editar Leitura">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                <form method="POST" style="display:inline-block;" onsubmit="return confirm('Deseja remover esta leitura?')">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="idorigem" value="<?= (int)$leitura['idorigem'] ?>">
                                                    <button type="submit" name="delete_leitura" class="btn-action-table btn-delete" title="Excluir Leitura">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>

                                        <div class="modal fade" id="editModal<?= $leitura['idorigem'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">
                                                    <form method="POST">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                        <input type="hidden" name="idorigem" value="<?= (int)$leitura['idorigem'] ?>">

                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Editar Leitura</h5>
                                                            <button type="button" class="close" data-dismiss="modal">
                                                                <span>&times;</span>
                                                            </button>
                                                        </div>

                                                        <div class="modal-body text-left">
                                                            <div class="form-group">
                                                                <label>Nome</label>
                                                                <input type="text" name="nome" class="form-control" required value="<?= htmlspecialchars($leitura['nome']) ?>">
                                                            </div>

                                                            <div class="form-group">
                                                                <label>Dispositivo</label>
                                                                <select name="macptqa" class="form-control" required>
                                                                    <?php
                                                                    $stmtDispositivos->execute();
                                                                    while ($disp = $stmtDispositivos->fetch(PDO::FETCH_ASSOC)):
                                                                    ?>
                                                                        <option value="<?= htmlspecialchars($disp['idmacptqa']) ?>" <?= $disp['idmacptqa'] === $leitura['macptqaptqa_idmacptqa'] ? 'selected' : '' ?>>
                                                                            <?= htmlspecialchars($disp['nome']) ?>
                                                                        </option>
                                                                    <?php endwhile; ?>
                                                                </select>
                                                            </div>

                                                            <div class="form-group">
                                                                <label>Localidade</label>
                                                                <select name="localidade" class="form-control" required>
                                                                    <?php foreach ($localidades as $local): ?>
                                                                        <option value="<?= (int)$local['idlocalidade'] ?>" <?= (int)$local['idlocalidade'] === (int)$leitura['localidade_idlocalidade'] ? 'selected' : '' ?>>
                                                                            <?= htmlspecialchars($local['nome']) ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>

                                                            <div class="form-row">
                                                                <div class="form-group col-md-6">
                                                                    <label>Data Inicial</label>
                                                                    <input type="date" name="datainicial" class="form-control" value="<?= htmlspecialchars($leitura['datainicial']) ?>">
                                                                </div>

                                                                <div class="form-group col-md-6">
                                                                    <label>Data Final</label>
                                                                    <input type="date" name="datafinal" class="form-control" value="<?= htmlspecialchars($leitura['datafinal']) ?>">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                                                            <button type="submit" name="editar_leitura" class="btn btn-custom">Salvar</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Nenhuma leitura cadastrada.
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