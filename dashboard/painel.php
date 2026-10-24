<?php
require_once 'includes/auth.php';
require_once '../backend/conecta_bd.php';

global $conn;

date_default_timezone_set('America/Sao_Paulo');

/* =========================================================
   CONTADORES DO SISTEMA
========================================================= */

// Dispositivos ativos
$sqlDispositivos = "
    SELECT COUNT(*) AS total
    FROM macptqa
    WHERE ativo = 1
";

$totalDispositivos = (int) $conn
    ->query($sqlDispositivos)
    ->fetch(PDO::FETCH_ASSOC)['total'];

// Localidades cadastradas
$sqlLocais = "
    SELECT COUNT(*) AS total
    FROM localidade
";

$totalLocais = (int) $conn
    ->query($sqlLocais)
    ->fetch(PDO::FETCH_ASSOC)['total'];

$sqlLeiturasHoje = "
    SELECT COUNT(*) AS total
    FROM leituraptqa
    WHERE datahora >= :inicioHoje
      AND datahora < :inicioAmanha
";

$stmtHoje = $conn->prepare($sqlLeiturasHoje);
$stmtHoje->execute([
    ':inicioHoje'   => date('Y-m-d 00:00:00'),
    ':inicioAmanha' => date('Y-m-d 00:00:00', strtotime('tomorrow'))
]);

$totalLeiturasHoje = (int) $stmtHoje
    ->fetch(PDO::FETCH_ASSOC)['total'];


/* =========================================================
   ÚLTIMAS LEITURAS
========================================================= */

// Usa a data e a hora da medição para encontrar os registros
// mais recentes. O ID serve como critério adicional em empates.

$sqlLeituras = "
    SELECT
        idleituraptqa,
        eco2,
        tvoc,
        temperatura,
        umidade,
        aqi,
        DATE(datahora) AS dataleitura,
        TIME(datahora) AS horaleitura
    FROM leituraptqa
    WHERE datahora IS NOT NULL
    ORDER BY
        datahora DESC,
        idleituraptqa DESC
    LIMIT 5
";

$stmtLeituras = $conn->query($sqlLeituras);
$ultimasLeituras = $stmtLeituras->fetchAll(PDO::FETCH_ASSOC);

$leitura = $ultimasLeituras[0] ?? null;



/* =========================================================
   TEMPO E SITUAÇÃO DA COLETA
========================================================= */

$tempoUltimaLeitura = 'Sem dados';
$statusColeta = 'Sem dados';
$classeColeta = 'badge-user';
$descricaoColeta = 'Ainda não há leituras registradas.';

if ($leitura) {
    try {
        $dataHoraTexto = $leitura['dataleitura'] . ' ' . $leitura['horaleitura'];
        $ultimaDataHora = new DateTimeImmutable($dataHoraTexto);
        $agora = new DateTimeImmutable('now');

        $segundos = $agora->getTimestamp() - $ultimaDataHora->getTimestamp();

        if ($segundos < 0) {
            $tempoUltimaLeitura = 'Data futura';
            $statusColeta = 'Verificar horário';
            $classeColeta = 'badge-user';
            $descricaoColeta = 'A última leitura está com horário futuro.';
        } else {
            $minutos = (int) floor($segundos / 60);

            if ($minutos < 1) {
                $tempoUltimaLeitura = 'Há menos de 1 min';
            } elseif ($minutos < 60) {
                $tempoUltimaLeitura = "Há {$minutos} min";
            } else {
                $horas = (int) floor($minutos / 60);
                $minutosRestantes = $minutos % 60;

                if ($horas < 24) {
                    $tempoUltimaLeitura = "{$horas}h {$minutosRestantes}min";
                } else {
                    $dias = (int) floor($horas / 24);
                    $horasRestantes = $horas % 24;
                    $tempoUltimaLeitura = "{$dias}d {$horasRestantes}h";
                }
            }

            // A coleta costuma ocorrer em intervalos próximos de 15 minutos.
            // Este indicador avalia apenas a chegada de registros ao banco.
            if ($minutos <= 25) {
                $statusColeta = 'Recebendo dados';
                $classeColeta = 'badge-adm';
                $descricaoColeta = 'Há registros recentes no sistema.';
            } elseif ($minutos <= 45) {
                $statusColeta = 'Coleta atrasada';
                $classeColeta = 'badge-user';
                $descricaoColeta = 'A última leitura demorou mais que o esperado.';
            } else {
                $statusColeta = 'Sem dados recentes';
                $classeColeta = 'badge-danger';
                $descricaoColeta = 'Verifique a coleta e o registro das leituras.';
            }
        }
    } catch (Exception $e) {
        $tempoUltimaLeitura = 'Data indisponível';
        $statusColeta = 'Verificar registro';
        $classeColeta = 'badge-user';
        $descricaoColeta = 'Não foi possível interpretar a data da leitura.';
    }
}


/* =========================================================
   CLASSIFICAÇÃO INTERNA DA QUALIDADE DO AR
========================================================= */

$qualidadeAr = 'Sem dados';
$classeAr = 'badge-user';
$descricaoAr = 'Nenhuma leitura encontrada.';

if ($leitura) {
    $eco2 = (float) $leitura['eco2'];
    $tvoc = (float) $leitura['tvoc'];
    $aqi = (float) $leitura['aqi'];

    $pontuacao = 0;

    // eCO2
    if ($eco2 >= 800 && $eco2 <= 1200) {
        $pontuacao += 1;
    } elseif ($eco2 > 1200) {
        $pontuacao += 2;
    }

    // TVOC
    if ($tvoc >= 250 && $tvoc <= 500) {
        $pontuacao += 1;
    } elseif ($tvoc > 500) {
        $pontuacao += 2;
    }

    // AQI
    if ($aqi > 50 && $aqi <= 100) {
        $pontuacao += 1;
    } elseif ($aqi > 100) {
        $pontuacao += 2;
    }

    if ($pontuacao <= 1) {
        $qualidadeAr = 'Boa';
        $classeAr = 'badge-adm';
        $descricaoAr = 'Classificação interna: boa.';
    } elseif ($pontuacao <= 3) {
        $qualidadeAr = 'Moderada';
        $classeAr = 'badge-user';
        $descricaoAr = 'Classificação interna: moderada.';
    } else {
        $qualidadeAr = 'Ruim';
        $classeAr = 'badge-danger';
        $descricaoAr = 'Classificação interna: ruim.';
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Painel - PETEQUINHA</title>

    <link
        rel="shortcut icon"
        href="../ASSETS/IMG/icone_navegador_ptqa.png"
        type="image/x-icon">

    <link rel="stylesheet" href="../ASSETS/CSS/styledashboard.css">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* =====================================================
           BARRA MOBILE
        ===================================================== */

        .topbar-mobile-fix {
            display: none;
            background: var(--card);
            padding: 15px 20px;
            border-bottom: 1px solid var(--border);
            align-items: center;
            gap: 15px;
            width: 100%;
            flex-shrink: 0;
            box-sizing: border-box;
        }

        .menu-toggle-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }

        /* =====================================================
           SEÇÕES DO PAINEL
        ===================================================== */

        .dashboard-section {
            margin-top: 25px;
        }

        .section-heading {
            margin-bottom: 15px;
        }

        .section-heading h2 {
            margin: 0 0 6px;
            font-size: 1.2rem;
            color: var(--text);
        }

        .section-heading p {
            margin: 0;
            color: var(--text-muted, var(--text));
            opacity: 0.75;
            font-size: 0.9rem;
        }

        .dashboard-card small {
            display: block;
            margin-top: 5px;
        }

        .dashboard-card .status-line {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        /* =====================================================
           TABELA DE LEITURAS
        ===================================================== */

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        .readings-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 760px;
            color: var(--text);
        }

        .readings-table th,
        .readings-table td {
            padding: 13px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }

        .readings-table th {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            opacity: 0.7;
        }

        .readings-table td {
            font-size: 0.9rem;
        }

        .readings-table tbody tr:last-child td {
            border-bottom: none;
        }

        .readings-table tbody tr:hover {
            background: color-mix(in srgb, var(--border) 25%, transparent);
        }

        .reading-date {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .reading-date small {
            opacity: 0.7;
        }

        .empty-state {
            padding: 30px 15px;
            text-align: center;
            color: var(--text);
            opacity: 0.7;
        }

        .panel-note {
            margin-top: 15px;
            font-size: 0.82rem;
            line-height: 1.5;
            opacity: 0.7;
        }

        .panel-refresh {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: var(--text);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 9px 12px;
            font-size: 0.85rem;
        }

        .panel-refresh:hover {
            opacity: 0.75;
        }

        .page-card .card-header {
            gap: 15px;
            flex-wrap: wrap;
        }

        .page-card .card-header>div {
            min-width: 0;
        }

        /* =====================================================
           RESPONSIVIDADE
        ===================================================== */

        @media (max-width: 992px) {
            .topbar-mobile-fix {
                display: flex;
            }

            .sidebar-toggle-btn {
                display: none !important;
            }

            .main-wrapper>header,
            .main-wrapper>.main-header {
                display: none !important;
            }

            .card-grid {
                display: grid !important;
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)) !important;
                gap: 15px !important;
            }
        }

        @media (max-width: 576px) {
            .card-grid {
                grid-template-columns: 1fr !important;
            }

            .dashboard-card p {
                display: flex;
                flex-direction: column;
                gap: 6px;
                align-items: flex-start;
                margin-top: 4px;
            }

            .dashboard-card p span {
                margin-left: 0 !important;
                display: inline-block;
            }

            .page-card {
                padding: 16px !important;
            }

            .panel-refresh {
                width: fit-content;
            }
        }
    </style>
</head>

<body>

    <div class="dashboard-wrapper">

        <?php include 'includes/sidebar.php'; ?>

        <div class="main-wrapper">

            <div class="topbar-mobile-fix">
                <button
                    class="menu-toggle-btn"
                    onclick="toggleSidebar()"
                    aria-label="Abrir menu">
                    <i class="fas fa-bars"></i>
                </button>

                <h2 style="font-size: 1.2rem; margin: 0; font-weight: 700; color: var(--text);">
                    PETEQUINHA
                </h2>
            </div>

            <main class="main-content">

                <?php include 'includes/header.php'; ?>

                <!-- VISÃO GERAL -->
                <div class="section-heading">
                    <h2><i class="fas fa-gauge-high"></i> Visão geral</h2>
                    <p>Resumo operacional do sistema PTQA.</p>
                </div>

                <div class="card-grid">

                    <div class="dashboard-card">
                        <div class="card-icon">
                            <i class="fas fa-wind"></i>
                        </div>
                        <div>
                            <h3>Qualidade do ar</h3>
                            <p><strong><?= htmlspecialchars($qualidadeAr) ?></strong></p>
                            <div class="status-line">
                                <span class="<?= htmlspecialchars($classeAr) ?>">
                                    <?= htmlspecialchars($descricaoAr) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-icon">
                            <i class="fas fa-microchip"></i>
                        </div>
                        <div>
                            <h3>Dispositivos</h3>
                            <p><?= number_format($totalDispositivos, 0, ',', '.') ?></p>
                            <small>Dispositivos marcados como ativos</small>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h3>Localidades</h3>
                            <p><?= number_format($totalLocais, 0, ',', '.') ?></p>
                            <small>Locais cadastrados no sistema</small>
                        </div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <div>
                            <h3>Leituras de hoje</h3>
                            <p><?= number_format($totalLeiturasHoje, 0, ',', '.') ?></p>
                            <small>Registros com a data de hoje</small>
                        </div>
                    </div>

                </div>

                <!-- MONITORAMENTO DA COLETA -->
                <section class="dashboard-section">

                    <div class="section-heading">
                        <h2><i class="fas fa-satellite-dish"></i> Monitoramento da coleta</h2>
                        <p>Situação baseada no horário da última leitura registrada no banco.</p>
                    </div>

                    <div class="card-grid">

                        <div class="dashboard-card">
                            <div class="card-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div>
                                <h3>Última leitura</h3>
                                <p><?= htmlspecialchars($tempoUltimaLeitura) ?></p>

                                <?php if ($leitura): ?>
                                    <small>
                                        <?= htmlspecialchars(date('d/m/Y', strtotime($leitura['dataleitura']))) ?>
                                        às
                                        <?= htmlspecialchars(substr($leitura['horaleitura'], 0, 8)) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="dashboard-card">
                            <div class="card-icon">
                                <i class="fas fa-signal"></i>
                            </div>
                            <div>
                                <h3>Estado da coleta</h3>
                                <p><?= htmlspecialchars($statusColeta) ?></p>
                                <div class="status-line">
                                    <span class="<?= htmlspecialchars($classeColeta) ?>">
                                        <?= htmlspecialchars($descricaoColeta) ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                    </div>
                </section>

                <!-- ÚLTIMAS LEITURAS -->
                <section class="dashboard-section">

                    <div class="page-card">

                        <div class="card-header">
                            <div>
                                <h2 class="page-title">
                                    <i class="fas fa-list-ul"></i>
                                    Últimas leituras
                                </h2>
                                <p class="text-muted">
                                    Os cinco registros mais recentes encontrados no banco.
                                </p>
                            </div>

                            <a
                                href=""
                                class="panel-refresh"
                                title="Atualizar os dados do painel"
                                aria-label="Atualizar painel">
                                <i class="fas fa-rotate-right"></i>
                                Atualizar
                            </a>
                        </div>

                        <?php if (!empty($ultimasLeituras)): ?>

                            <div class="table-container">
                                <table class="readings-table">
                                    <thead>
                                        <tr>
                                            <th><i class="far fa-calendar-alt"></i> Data e hora</th>
                                            <th><i class="fas fa-temperature-high"></i> Temperatura</th>
                                            <th><i class="fas fa-tint"></i> Umidade</th>
                                            <th><i class="fas fa-smog"></i> eCO₂</th>
                                            <th><i class="fas fa-industry"></i> TVOC</th>
                                            <th><i class="fas fa-wind"></i> AQI</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($ultimasLeituras as $item): ?>
                                            <tr>
                                                <td>
                                                    <div class="reading-date">
                                                        <strong>
                                                            <?= htmlspecialchars(date('d/m/Y', strtotime($item['dataleitura']))) ?>
                                                        </strong>
                                                        <small>
                                                            <?= htmlspecialchars(substr($item['horaleitura'], 0, 8)) ?>
                                                        </small>
                                                    </div>
                                                </td>

                                                <td>
                                                    <?= number_format((float) $item['temperatura'], 1, ',', '.') ?> °C
                                                </td>

                                                <td>
                                                    <?= number_format((float) $item['umidade'], 1, ',', '.') ?>%
                                                </td>

                                                <td>
                                                    <?= number_format((float) $item['eco2'], 0, ',', '.') ?> ppm
                                                </td>

                                                <td>
                                                    <?= number_format((float) $item['tvoc'], 0, ',', '.') ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars((string) $item['aqi']) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        <?php else: ?>

                            <div class="empty-state">
                                <i class="fas fa-database fa-2x"></i>
                                <p>Nenhuma leitura foi encontrada no banco.</p>
                            </div>

                        <?php endif; ?>

                    </div>
                </section>

            </main>
        </div>
    </div>

    <script src="includes/sidebar.js"></script>

</body>

</html>