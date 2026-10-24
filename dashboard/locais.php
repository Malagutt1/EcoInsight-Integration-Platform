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

$mensagem = '';
$erro = '';

/* =========================================================
   EXCLUIR LOCALIDADE
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_localidade'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $idDelete = filter_input(
        INPUT_POST,
        'idlocalidade',
        FILTER_VALIDATE_INT
    );

    if (!$idDelete || $idDelete <= 0) {
        $erro = 'ID inválido.';
    } else {

        $sqlDelete = "
            DELETE FROM localidade
            WHERE idlocalidade = ?
            LIMIT 1
        ";

        $stmtDelete = $conn->prepare($sqlDelete);

        if ($stmtDelete->execute([$idDelete])) {

            $_SESSION['mensagem_sucesso'] = 'Localidade removida com sucesso.';

            header('Location: locais.php');
            exit();
        } else {
            $erro = 'Erro ao remover localidade.';
        }
    }
}

/* =========================================================
   CADASTRAR LOCALIDADE
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['cadastrar_localidade'])
) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die('Token CSRF inválido.');
    }

    $bloco = trim($_POST['bloco'] ?? '');
    $nome = trim($_POST['nome'] ?? '');

    $bloco = preg_replace('/\s+/', ' ', $bloco);
    $nome = preg_replace('/\s+/', ' ', $nome);

    if (empty($bloco)) {
        $erro = 'Digite o bloco.';
    } elseif (mb_strlen($bloco) > 50) {
        $erro = 'Bloco inválido.';
    } elseif (empty($nome)) {
        $erro = 'Digite o nome da sala/local.';
    } elseif (mb_strlen($nome) > 100) {
        $erro = 'Nome inválido.';
    } else {

        /* =============================================
           VERIFICA DUPLICIDADE
        ============================================= */

        $sqlExiste = "
            SELECT idlocalidade
            FROM localidade
            WHERE
                LOWER(bloco) = LOWER(?)
            AND
                LOWER(nome) = LOWER(?)
            LIMIT 1
        ";

        $stmtExiste = $conn->prepare($sqlExiste);
        $stmtExiste->execute([$bloco, $nome]);

        if ($stmtExiste->fetch()) {
            $erro = 'Essa localidade já existe neste bloco.';
        } else {

            $sqlInsert = "
                INSERT INTO localidade
                (
                    bloco,
                    nome
                )
                VALUES
                (
                    ?,
                    ?
                )
            ";

            $stmtInsert = $conn->prepare($sqlInsert);

            if (
                $stmtInsert->execute([
                    $bloco,
                    $nome
                ])
            ) {

                $_SESSION['mensagem_sucesso'] = 'Localidade cadastrada com sucesso.';

                header('Location: locais.php');
                exit();
            } else {
                $erro = 'Erro ao cadastrar localidade.';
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
   BUSCA LOCALIDADES
========================================================= */

$sqlLocais = "
    SELECT
        idlocalidade,
        bloco,
        nome
    FROM localidade
    ORDER BY
        bloco ASC,
        nome ASC
";

$stmtLocais = $conn->query($sqlLocais);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Localidades</title>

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
                        <div>
                            <h1 class="page-title mb-1">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                Localidades
                            </h1>
                            <p class="text-muted mb-0">
                                Cadastro e gerenciamento de blocos e salas.
                            </p>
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
                                Nova Localidade
                            </h2>
                        </div>

                        <form method="POST" autocomplete="off" class="mt-3">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label>Bloco</label>
                                    <input type="text" name="bloco" class="form-control" maxlength="50" required placeholder="Ex: Bloco F" spellcheck="false">
                                </div>

                                <div class="form-group col-md-8">
                                    <label>Sala / Local</label>
                                    <input type="text" name="nome" class="form-control" maxlength="100" required placeholder="Ex: F52" spellcheck="false">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-custom mt-2" name="cadastrar_localidade">
                                <i class="fas fa-save mr-2"></i>
                                Cadastrar Localidade
                            </button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th width="100">ID</th>
                                    <th width="220">Bloco</th>
                                    <th>Sala / Local</th>
                                    <th width="120" class="text-center">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($stmtLocais->rowCount() > 0): ?>
                                    <?php while ($local = $stmtLocais->fetch(PDO::FETCH_ASSOC)): ?>
                                        <tr>
                                            <td>#<?= (int)$local['idlocalidade'] ?></td>
                                            <td>
                                                <span class="badge-adm">
                                                    <?= htmlspecialchars($local['bloco']) ?>
                                                </span>
                                            </td>
                                            <td class="font-weight-bold" style="color: #2D3748;">
                                                <?= htmlspecialchars($local['nome']) ?>
                                            </td>
                                            <td class="text-center">
                                                <form method="POST" style="display:inline-block;" onsubmit="return confirm('Deseja realmente excluir esta localidade?')">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="idlocalidade" value="<?= (int)$local['idlocalidade'] ?>">
                                                    <button type="submit" name="delete_localidade" class="btn-action-table btn-delete" title="Excluir Localidade">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            Nenhuma localidade cadastrada.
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