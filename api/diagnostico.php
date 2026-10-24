<?php
require_once "../backend/conecta_bd.php";
date_default_timezone_set('America/Sao_Paulo');

/*
 * Central de Diagnóstico PTQA
 * Somente leitura. Usa datahora como fonte temporal principal.
 * Ajuste o caminho do require_once caso este arquivo fique em outra pasta.
 */

try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $db = $pdo;
    } elseif (isset($conn) && $conn instanceof PDO) {
        $db = $conn;
    } else {
        throw new RuntimeException("Conexão PDO não encontrada.");
    }

    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Resumo do histórico. As colunas antigas de data/hora não são usadas
    // para monitoramento, pois deixaram de ser preenchidas nas novas leituras.
    $resumo = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(datahora IS NULL) AS sem_datahora,
            SUM(datahora >= NOW() + INTERVAL 5 MINUTE) AS datahora_futura,
            MIN(datahora) AS primeira_leitura,
            MAX(datahora) AS ultima_leitura,
            COUNT(DISTINCT macptqa_idmacptqa) AS dispositivos_com_leituras
        FROM leituraptqa
    ")->fetch();

    // Dispositivos ativos/inativos e tipos cadastrados.
    $dispositivos = $db->query("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(ativo = 1), 0) AS ativos,
            COALESCE(SUM(ativo = 0), 0) AS inativos,
            COALESCE(SUM(local = 'movel'), 0) AS moveis,
            COALESCE(SUM(local = 'fixo'), 0) AS fixos
        FROM macptqa
    ")->fetch();

    // Uma linha por dispositivo. A última leitura é procurada individualmente,
    // para que um equipamento silencioso não fique escondido pelos outros.
    $sqlDispositivosDetalhe = "
        SELECT
            m.idmacptqa AS id,
            m.local AS tipo,
            m.ativo,
            (
                SELECT l.datahora
                FROM leituraptqa l
                WHERE l.macptqa_idmacptqa = m.idmacptqa
                  AND l.datahora IS NOT NULL
                ORDER BY l.datahora DESC, l.idleituraptqa DESC
                LIMIT 1
            ) AS ultima_datahora,
            (
                SELECT l.eco2
                FROM leituraptqa l
                WHERE l.macptqa_idmacptqa = m.idmacptqa
                  AND l.datahora IS NOT NULL
                ORDER BY l.datahora DESC, l.idleituraptqa DESC
                LIMIT 1
            ) AS eco2,
            (
                SELECT l.tvoc
                FROM leituraptqa l
                WHERE l.macptqa_idmacptqa = m.idmacptqa
                  AND l.datahora IS NOT NULL
                ORDER BY l.datahora DESC, l.idleituraptqa DESC
                LIMIT 1
            ) AS tvoc,
            (
                SELECT l.temperatura
                FROM leituraptqa l
                WHERE l.macptqa_idmacptqa = m.idmacptqa
                  AND l.datahora IS NOT NULL
                ORDER BY l.datahora DESC, l.idleituraptqa DESC
                LIMIT 1
            ) AS temperatura,
            (
                SELECT l.umidade
                FROM leituraptqa l
                WHERE l.macptqa_idmacptqa = m.idmacptqa
                  AND l.datahora IS NOT NULL
                ORDER BY l.datahora DESC, l.idleituraptqa DESC
                LIMIT 1
            ) AS umidade,
            (
                SELECT l.aqi
                FROM leituraptqa l
                WHERE l.macptqa_idmacptqa = m.idmacptqa
                  AND l.datahora IS NOT NULL
                ORDER BY l.datahora DESC, l.idleituraptqa DESC
                LIMIT 1
            ) AS aqi
        FROM macptqa m
        ORDER BY m.ativo DESC, m.local ASC, m.idmacptqa ASC
    ";
    $listaDispositivos = $db->query($sqlDispositivosDetalhe)->fetchAll();

    // Histórico curto por dispositivo para que o gráfico não misture sensores diferentes.
    $sqlHistoricoSensor = $db->prepare("
        SELECT datahora, eco2, tvoc, temperatura, umidade, aqi
        FROM leituraptqa
        WHERE macptqa_idmacptqa = :id
          AND datahora IS NOT NULL
        ORDER BY datahora DESC, idleituraptqa DESC
        LIMIT 20
    ");
    $historicoSensores = [];
    foreach ($listaDispositivos as $dispositivo) {
        $idDispositivo = (int)$dispositivo['id'];
        $sqlHistoricoSensor->execute(['id' => $idDispositivo]);
        $linhasSensor = $sqlHistoricoSensor->fetchAll();
        $historicoSensores[(string)$idDispositivo] = array_reverse(array_map(fn($r) => [
            'label' => date('d/m H:i', strtotime($r['datahora'])),
            'eco2' => is_numeric($r['eco2']) ? (float)$r['eco2'] : null,
            'tvoc' => is_numeric($r['tvoc']) ? (float)$r['tvoc'] : null,
            'temperatura' => is_numeric($r['temperatura']) ? (float)$r['temperatura'] : null,
            'umidade' => is_numeric($r['umidade']) ? (float)$r['umidade'] : null,
            'aqi' => is_numeric($r['aqi']) ? (float)$r['aqi'] : null,
        ], $linhasSensor));
    }

    // Leituras por hora nas últimas 24 horas.
    $porHora = $db->query("
        SELECT DATE_FORMAT(datahora, '%Y-%m-%d %H:00:00') AS hora, COUNT(*) AS quantidade
        FROM leituraptqa
        WHERE datahora >= NOW() - INTERVAL 24 HOUR
          AND datahora <= NOW()
        GROUP BY DATE_FORMAT(datahora, '%Y-%m-%d %H:00:00')
        ORDER BY hora
    ")->fetchAll();

    // Leituras por dia, incluindo dias com zero registros no gráfico via JS.
    $porDia = $db->query("
        SELECT DATE(datahora) AS dia, COUNT(*) AS quantidade
        FROM leituraptqa
        WHERE datahora >= CURDATE() - INTERVAL 6 DAY
          AND datahora < CURDATE() + INTERVAL 1 DAY
        GROUP BY DATE(datahora)
        ORDER BY dia
    ")->fetchAll();

    // Últimas 20 leituras válidas. Pressão e colunas legadas foram retiradas.
    $recentes = $db->query("
        SELECT
            l.idleituraptqa AS id,
            l.macptqa_idmacptqa AS dispositivo,
            m.local AS tipo,
            l.datahora,
            l.eco2,
            l.tvoc,
            l.temperatura,
            l.umidade,
            l.aqi
        FROM leituraptqa l
        LEFT JOIN macptqa m ON m.idmacptqa = l.macptqa_idmacptqa
        WHERE l.datahora IS NOT NULL
        ORDER BY l.datahora DESC, l.idleituraptqa DESC
        LIMIT 20
    ")->fetchAll();

    // Contagem de leituras de hoje.
    $hoje = $db->query("
        SELECT COUNT(*) AS total
        FROM leituraptqa
        WHERE datahora >= CURDATE()
          AND datahora < CURDATE() + INTERVAL 1 DAY
    ")->fetch();
} catch (Throwable $e) {
    error_log("Diagnóstico PTQA: " . $e->getMessage());
    http_response_code(500);
    exit('<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Erro</title><p>Não foi possível carregar o diagnóstico. Verifique o log do servidor.</p></html>');
}

function h($valor): string
{
    return htmlspecialchars($valor === null ? '—' : (string)$valor, ENT_QUOTES, 'UTF-8');
}
function numero($valor): string
{
    return number_format((float)$valor, 0, ',', '.');
}
function decimalBr($valor, int $casas = 1): string
{
    return $valor === null ? '—' : number_format((float)$valor, $casas, ',', '.');
}
function dataBr($valor): string
{
    if (!$valor) return 'Nunca';
    $ts = strtotime((string)$valor);
    return $ts === false ? (string)$valor : date('d/m/Y H:i:s', $ts);
}
function tempoDecorrido($valor): string
{
    if (!$valor) return 'Sem leitura';
    $ts = strtotime((string)$valor);
    if ($ts === false) return 'Data inválida';
    $segundos = time() - $ts;
    if ($segundos < -300) return 'Data no futuro';
    if ($segundos < 60) return 'Agora mesmo';
    if ($segundos < 3600) return floor($segundos / 60) . ' min';
    if ($segundos < 86400) {
        $horas = floor($segundos / 3600);
        $minutos = floor(($segundos % 3600) / 60);
        return $horas . ' h ' . $minutos . ' min';
    }
    return floor($segundos / 86400) . ' d ' . floor(($segundos % 86400) / 3600) . ' h';
}
function situacaoDispositivo(array $d): array
{
    if ((int)$d['ativo'] !== 1) return ['Inativo', 'inativo'];
    if (empty($d['ultima_datahora'])) return ['Sem dados', 'critico'];
    $ts = strtotime((string)$d['ultima_datahora']);
    if ($ts === false) return ['Data inválida', 'critico'];
    $idade = time() - $ts;
    if ($idade < -300) return ['Data futura', 'atencao'];
    if ($idade > 20 * 60) return ['Atrasado', 'critico'];
    return ['Operacional', 'normal'];
}

$ativos = (int)$dispositivos['ativos'];
$atrasados = 0;
$operacionais = 0;
$semDados = 0;
foreach ($listaDispositivos as $d) {
    if ((int)$d['ativo'] !== 1) continue;
    [$status] = situacaoDispositivo($d);
    if ($status === 'Atrasado' || $status === 'Data inválida' || $status === 'Data futura') $atrasados++;
    elseif ($status === 'Sem dados') $semDados++;
    elseif ($status === 'Operacional') $operacionais++;
}

$avisos = [];
if ((int)$resumo['sem_datahora'] > 0) {
    $avisos[] = ['critico', 'Registros sem datahora', numero($resumo['sem_datahora']) . ' registros não têm timestamp e não entram nos gráficos temporais.'];
}
if ((int)$resumo['datahora_futura'] > 0) {
    $avisos[] = ['atencao', 'Timestamps no futuro', numero($resumo['datahora_futura']) . ' registros têm datahora mais de cinco minutos à frente do relógio do servidor.'];
}
if ($ativos > 0 && $operacionais === 0 && $atrasados + $semDados > 0) {
    $avisos[] = ['critico', 'Nenhum dispositivo ativo está dentro do intervalo esperado', 'Confira a conexão dos equipamentos e o processo que grava as leituras.'];
} elseif ($atrasados > 0 || $semDados > 0) {
    $avisos[] = ['critico', 'Dispositivos que precisam de verificação', ($atrasados + $semDados) . ' dispositivo(s) ativo(s) estão atrasados ou nunca enviaram uma leitura válida.'];
}
if ((int)$hoje['total'] === 0) {
    $avisos[] = ['atencao', 'Nenhuma leitura registrada hoje', 'Não há leituras com datahora dentro do dia atual.'];
}

$horaPorChave = [];
foreach ($porHora as $r) {
    $horaPorChave[$r['hora']] = (int)$r['quantidade'];
}
$dadosHora = [];
$inicioHora = strtotime(date('Y-m-d H:00:00', time() - 23 * 3600));
for ($i = 0; $i < 24; $i++) {
    $ts = $inicioHora + $i * 3600;
    $chave = date('Y-m-d H:00:00', $ts);
    $dadosHora[] = ['label' => date('H', $ts) . 'h', 'value' => $horaPorChave[$chave] ?? 0];
}
$diaPorChave = [];
foreach ($porDia as $r) {
    $diaPorChave[$r['dia']] = (int)$r['quantidade'];
}
$dadosDia = [];
for ($i = 6; $i >= 0; $i--) {
    $dia = date('Y-m-d', strtotime(date('Y-m-d') . " -$i days"));
    $dadosDia[] = ['label' => date('d/m', strtotime($dia)), 'value' => $diaPorChave[$dia] ?? 0];
}
$dadosSensores = $historicoSensores;
?>
<!doctype html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diagnóstico PTQA</title>
    <style>
        :root {
            --page-bg: #C8DCE4;
            --card-bg: #f3f3f3;
            --card-accent: rgba(0, 0, 0, 0.05);
            --card-radius: 12px;
            --card-padding: 18px;
            --card-shadow: 0 4px 12px rgba(24, 44, 55, 0.06);
            --color-primary: #7C5CAE;
            --color-primary-dark: #5D3FA0;
            --color-secondary: #6B9BD1;
            --color-accent: #9B7FB5;
            --text: #20242a;
            --muted: #626b73;
            --border: #d7dce0;
            --green: #28764a;
            --green-bg: #e8f4ec;
            --amber: #946200;
            --amber-bg: #fff3d5;
            --red: #a83232;
            --red-bg: #fdeaea;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            background: var(--page-bg);
            color: var(--text);
            font: 14px/1.5 Arial, Helvetica, sans-serif;
        }

        main {
            width: min(1500px, 100%);
            margin: 0 auto;
        }

        header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 20px;
        }

        .brand {
            display: flex;
            gap: 13px;
            align-items: center;
        }

        .brand-mark {
            width: 10px;
            min-width: 10px;
            height: 46px;
            border-radius: 4px;
            background: var(--color-primary);
        }

        h1 {
            margin: 0 0 4px;
            font-size: clamp(23px, 3vw, 31px);
            letter-spacing: -0.6px;
        }

        h2 {
            margin: 0;
            font-size: 17px;
            letter-spacing: -.2px;
        }

        p {
            margin: 5px 0 0;
        }

        .muted {
            color: var(--muted);
            font-size: 12px;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .button {
            border: 1px solid rgba(93, 63, 160, .24);
            border-radius: 8px;
            background: var(--card-bg);
            color: var(--color-primary-dark);
            padding: 9px 12px;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
        }

        .button:hover {
            background: #fff;
        }

        .section {
            margin-bottom: 18px;
        }

        .section-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 11px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .card {
            min-width: 0;
            padding: var(--card-padding);
            background: var(--card-bg);
            border: 1px solid rgba(0, 0, 0, .045);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .metric-label {
            display: block;
            color: var(--muted);
            font-size: 12px;
            margin-bottom: 7px;
        }

        .metric-value {
            display: block;
            font-size: clamp(22px, 2.5vw, 29px);
            line-height: 1.1;
            font-weight: 700;
            letter-spacing: -.7px;
            overflow-wrap: anywhere;
        }

        .metric-note {
            display: block;
            margin-top: 7px;
            font-size: 12px;
            color: var(--muted);
        }

        .status-line {
            display: flex;
            gap: 7px;
            align-items: center;
            margin-top: 9px;
            color: var(--muted);
            font-size: 12px;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            flex: 0 0 auto;
        }

        .normal {
            color: var(--green);
        }

        .atencao {
            color: var(--amber);
        }

        .critico {
            color: var(--red);
        }

        .inativo {
            color: var(--muted);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 20px;
            padding: 4px 8px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-pill.normal {
            background: var(--green-bg);
        }

        .status-pill.atencao {
            background: var(--amber-bg);
        }

        .status-pill.critico {
            background: var(--red-bg);
        }

        .status-pill.inativo {
            background: #e6e8ea;
        }

        .charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .chart-card {
            padding: var(--card-padding);
            background: var(--card-bg);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
            min-width: 0;
        }

        .chart {
            width: 100%;
            height: 175px;
            display: block;
        }

        .legend {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 6px;
            color: var(--muted);
            font-size: 11px;
        }

        .legend span {
            display: inline-flex;
            gap: 6px;
            align-items: center;
        }

        .legend i {
            width: 9px;
            height: 9px;
            border-radius: 2px;
            display: inline-block;
        }

        .alerts {
            display: grid;
            gap: 8px;
        }

        .alert {
            padding: 12px 14px;
            border-left: 4px solid;
            border-radius: 8px;
            background: var(--card-bg);
        }

        .alert.critico {
            border-color: var(--red);
        }

        .alert.atencao {
            border-color: #d39a20;
        }

        .alert strong {
            display: block;
            margin-bottom: 2px;
            color: var(--text);
        }

        .alert p {
            color: var(--muted);
            margin: 0;
            font-size: 12px;
        }

        .device-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .device {
            border: 1px solid var(--border);
            border-radius: 9px;
            padding: 13px;
            background: rgba(255, 255, 255, .42);
            min-width: 0;
        }

        .device-top {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: flex-start;
        }

        .device-name {
            font-weight: 700;
        }

        .device-type {
            text-transform: capitalize;
            color: var(--muted);
            font-size: 12px;
        }

        .device-time {
            font-size: 13px;
            font-weight: 700;
            margin-top: 12px;
            overflow-wrap: anywhere;
        }

        .sensor-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 7px;
            margin-top: 13px;
        }

        .sensor {
            padding: 8px;
            background: var(--card-accent);
            border-radius: 7px;
        }

        .sensor span {
            display: block;
            font-size: 10px;
            color: var(--muted);
        }

        .sensor strong {
            display: block;
            font-size: 14px;
            margin-top: 2px;
            overflow-wrap: anywhere;
        }

        .table-wrap {
            overflow: auto;
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            white-space: nowrap;
        }

        th,
        td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        th {
            background: #e7e5ed;
            color: #393047;
            font-weight: 700;
        }

        tbody tr:nth-child(even) {
            background: rgba(255, 255, 255, .42);
        }

        tbody tr:hover {
            background: rgba(124, 92, 174, .08);
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .empty {
            padding: 18px;
            color: var(--muted);
            background: rgba(255, 255, 255, .4);
            border-radius: 8px;
        }

        footer {
            color: var(--muted);
            font-size: 11px;
            padding: 5px 1px 18px;
        }

        @media (max-width: 1000px) {
            .grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .device-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            body {
                padding: 13px;
            }

            header {
                display: block;
            }

            .actions {
                margin-top: 14px;
            }

            .grid,
            .charts,
            .device-grid {
                grid-template-columns: 1fr;
            }

            .sensor-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .card,
            .chart-card {
                padding: 14px;
            }

            .metric-value {
                font-size: 24px;
            }
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .actions {
                display: none;
            }

            .card,
            .chart-card {
                box-shadow: none;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    <main>
        <header>
            <div class="brand">
                <div class="brand-mark" aria-hidden="true"></div>
                <div>
                    <h1>Diagnóstico PTQA</h1>
                    <p class="muted">Monitoramento de leituras e estado dos dispositivos</p>
                    <p class="muted">Atualizado em <?= h(date('d/m/Y H:i:s')) ?> · Limite de atraso: 20 minutos</p>
                </div>
            </div>
            <div class="actions">
                <a class="button" href="">Atualizar diagnóstico</a>
                <button class="button" type="button" onclick="window.print()">Imprimir</button>
            </div>
        </header>

        <section class="section grid" aria-label="Indicadores gerais">
            <article class="card">
                <span class="metric-label">Leituras armazenadas</span>
                <strong class="metric-value"><?= numero($resumo['total']) ?></strong>
                <span class="metric-note">Histórico completo da tabela</span>
            </article>
            <article class="card">
                <span class="metric-label">Dispositivos operacionais</span>
                <strong class="metric-value"><?= numero($operacionais) ?><span style="font-size:15px;color:var(--muted)"> / <?= numero($ativos) ?></span></strong>
                <div class="status-line normal"><i class="dot"></i> Enviaram dados nos últimos 20 min</div>
            </article>
            <article class="card">
                <span class="metric-label">Precisam de verificação</span>
                <strong class="metric-value" style="color:<?= ($atrasados + $semDados) > 0 ? 'var(--red)' : 'var(--green)' ?>"><?= numero($atrasados + $semDados) ?></strong>
                <span class="metric-note"><?= numero($atrasados) ?> atrasados · <?= numero($semDados) ?> sem leitura válida</span>
            </article>
            <article class="card">
                <span class="metric-label">Leituras de hoje</span>
                <strong class="metric-value"><?= numero($hoje['total']) ?></strong>
                <span class="metric-note"><?= numero($resumo['sem_datahora']) ?> registros sem datahora no histórico</span>
            </article>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>Atividade de coleta</h2><span class="muted">Horário do servidor: <?= h(date('H:i:s')) ?></span>
            </div>
            <div class="charts">
                <article class="chart-card">
                    <h2>Leituras por hora</h2>
                    <p class="muted">Últimas 24 horas · volume de registros</p>
                    <canvas id="chart-hour" class="chart" role="img" aria-label="Gráfico de leituras por hora nas últimas 24 horas"></canvas>
                </article>
                <article class="chart-card">
                    <h2>Leituras por dia</h2>
                    <p class="muted">Últimos 7 dias · volume de registros</p>
                    <canvas id="chart-day" class="chart" role="img" aria-label="Gráfico de leituras por dia nos últimos 7 dias"></canvas>
                </article>
            </div>
            <article class="chart-card" style="margin-top:12px">
                <div class="section-head">
                    <div>
                        <h2>Evolução dos sensores</h2>
                        <p class="muted">Histórico individual · selecione o dispositivo e a métrica</p>
                    </div>
                    <label class="muted" for="device-select">Dispositivo
                        <select id="device-select" class="button" style="margin-left:6px">
                            <?php foreach ($listaDispositivos as $d): ?>
                                <option value="<?= h($d['id']) ?>">#<?= h($d['id']) ?> · <?= h($d['tipo'] ?: 'tipo indefinido') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="muted" for="sensor-select">Métrica
                        <select id="sensor-select" class="button" style="margin-left:6px">
                            <option value="eco2">eCO₂</option>
                            <option value="tvoc">TVOC</option>
                            <option value="temperatura">Temperatura</option>
                            <option value="umidade">Umidade</option>
                            <option value="aqi">AQI</option>
                        </select>
                    </label>
                </div>
                <canvas id="chart-sensor" class="chart" role="img" aria-label="Gráfico da evolução da métrica selecionada nas últimas 20 leituras"></canvas>
            </article>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>Estado dos dispositivos</h2><span class="muted">Status calculado individualmente pela última datahora válida</span>
            </div>
            <?php if (!$listaDispositivos): ?>
                <div class="empty">Nenhum dispositivo cadastrado em macptqa.</div>
            <?php else: ?>
                <div class="device-grid">
                    <?php foreach ($listaDispositivos as $d): ?>
                        <?php [$status, $classe] = situacaoDispositivo($d); ?>
                        <article class="card">
                            <div class="device-top">
                                <div>
                                    <div class="device-name">Dispositivo #<?= h($d['id']) ?></div>
                                    <div class="device-type"><?= h($d['tipo'] ?: 'tipo não definido') ?> · <?= (int)$d['ativo'] === 1 ? 'cadastrado como ativo' : 'cadastrado como inativo' ?></div>
                                </div>
                                <span class="status-pill <?= h($classe) ?>"><i class="dot"></i><?= h($status) ?></span>
                            </div>
                            <div class="device-time"><?= h(tempoDecorrido($d['ultima_datahora'])) ?></div>
                            <div class="muted">Última leitura: <?= h(dataBr($d['ultima_datahora'])) ?></div>
                            <div class="sensor-grid">
                                <div class="sensor"><span>eCO₂</span><strong><?= h($d['eco2']) ?></strong></div>
                                <div class="sensor"><span>TVOC</span><strong><?= h($d['tvoc']) ?></strong></div>
                                <div class="sensor"><span>Temperatura</span><strong><?= h($d['temperatura'] === null ? null : decimalBr($d['temperatura'])) ?><?= $d['temperatura'] !== null ? ' °C' : '' ?></strong></div>
                                <div class="sensor"><span>Umidade</span><strong><?= h($d['umidade'] === null ? null : decimalBr($d['umidade'])) ?><?= $d['umidade'] !== null ? '%' : '' ?></strong></div>
                                <div class="sensor"><span>AQI</span><strong><?= h($d['aqi']) ?></strong></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>Ocorrências do diagnóstico</h2><span class="muted">Problemas ativos aparecem primeiro</span>
            </div>
            <?php if (!$avisos): ?>
                <div class="empty">Nenhuma ocorrência entre as verificações monitoradas. Isso não garante que todos os sensores estejam calibrados ou que os valores estejam corretos.</div>
            <?php else: ?>
                <div class="alerts">
                    <?php foreach ($avisos as [$tipo, $titulo, $texto]): ?>
                        <article class="alert <?= h($tipo) ?>">
                            <strong><?= h($titulo) ?></strong>
                            <p><?= h($texto) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="section">
            <div class="section-head">
                <h2>Últimas 20 leituras</h2><span class="muted">Ordenadas por datahora, mais recente primeiro</span>
            </div>
            <?php if (!$recentes): ?>
                <div class="empty">Nenhuma leitura com datahora válida encontrada.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Dispositivo</th>
                                <th>Tipo</th>
                                <th>Data e hora</th>
                                <th>eCO₂</th>
                                <th>TVOC</th>
                                <th>Temperatura</th>
                                <th>Umidade</th>
                                <th>AQI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentes as $r): ?>
                                <tr>
                                    <td><?= h($r['id']) ?></td>
                                    <td>#<?= h($r['dispositivo']) ?></td>
                                    <td><?= h($r['tipo'] ?: '—') ?></td>
                                    <td><?= h(dataBr($r['datahora'])) ?></td>
                                    <td><?= h($r['eco2']) ?></td>
                                    <td><?= h($r['tvoc']) ?></td>
                                    <td><?= h($r['temperatura'] === null ? null : decimalBr($r['temperatura'])) ?></td>
                                    <td><?= h($r['umidade'] === null ? null : decimalBr($r['umidade'])) ?></td>
                                    <td><?= h($r['aqi']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <footer>
            A central consulta somente dados existentes. Não corrige registros nem grava alterações. Atraso é calculado em relação ao relógio do servidor e ao timestamp mais recente de cada dispositivo ativo. Registros sem datahora não podem ser posicionados na linha do tempo.
        </footer>
    </main>
    <script>
        const hourly = <?= json_encode($dadosHora, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        const daily = <?= json_encode($dadosDia, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        const sensorData = <?= json_encode($dadosSensores, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

        // Desenha gráficos simples em canvas, sem bibliotecas externas.
        function drawBarChart(canvasId, rows) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const ratio = window.devicePixelRatio || 1;
            const width = canvas.clientWidth || 500;
            const height = canvas.clientHeight || 175;
            canvas.width = width * ratio;
            canvas.height = height * ratio;
            ctx.scale(ratio, ratio);
            ctx.clearRect(0, 0, width, height);

            const pad = {
                top: 15,
                right: 8,
                bottom: 29,
                left: 30
            };
            const plotW = width - pad.left - pad.right;
            const plotH = height - pad.top - pad.bottom;
            const values = rows.map(r => Number(r.value) || 0);
            const max = Math.max(1, ...values);
            const step = plotW / Math.max(1, rows.length);
            const barW = Math.max(3, step * 0.62);

            ctx.font = '10px Arial';
            ctx.strokeStyle = '#d7dce0';
            ctx.fillStyle = '#626b73';
            ctx.lineWidth = 1;
            for (let i = 0; i <= 3; i++) {
                const y = pad.top + plotH - (plotH * i / 3);
                ctx.beginPath();
                ctx.moveTo(pad.left, y);
                ctx.lineTo(width - pad.right, y);
                ctx.stroke();
                ctx.textAlign = 'right';
                ctx.fillText(String(Math.round(max * i / 3)), pad.left - 6, y + 3);
            }
            rows.forEach((row, i) => {
                const value = Number(row.value) || 0;
                const barH = value / max * plotH;
                const x = pad.left + i * step + (step - barW) / 2;
                const y = pad.top + plotH - barH;
                ctx.fillStyle = '#7C5CAE';
                ctx.fillRect(x, y, barW, Math.max(value > 0 ? 2 : 0, barH));
                const labelEvery = rows.length > 12 ? 4 : rows.length > 8 ? 2 : 1;
                if (i % labelEvery === 0 || i === rows.length - 1) {
                    ctx.fillStyle = '#626b73';
                    ctx.textAlign = 'center';
                    ctx.fillText(String(row.label), x + barW / 2, height - 9);
                }
            });
            if (!rows.length) {
                ctx.fillStyle = '#626b73';
                ctx.textAlign = 'center';
                ctx.fillText('Sem dados neste período', width / 2, height / 2);
            }
        }

        function drawLineChart(canvasId, rows, metric) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const ratio = window.devicePixelRatio || 1;
            const width = canvas.clientWidth || 700;
            const height = canvas.clientHeight || 175;
            canvas.width = width * ratio;
            canvas.height = height * ratio;
            ctx.scale(ratio, ratio);
            ctx.clearRect(0, 0, width, height);

            const points = rows.map(r => ({
                    label: r.label,
                    value: r[metric]
                }))
                .filter(p => p.value !== null && p.value !== undefined && Number.isFinite(Number(p.value)));
            const pad = {
                top: 15,
                right: 12,
                bottom: 29,
                left: 42
            };
            const plotW = width - pad.left - pad.right;
            const plotH = height - pad.top - pad.bottom;
            if (points.length < 2) {
                ctx.font = '12px Arial';
                ctx.fillStyle = '#626b73';
                ctx.textAlign = 'center';
                ctx.fillText('Dados insuficientes para mostrar uma tendência', width / 2, height / 2);
                return;
            }
            const vals = points.map(p => Number(p.value));
            const min = Math.min(...vals);
            const max = Math.max(...vals);
            const range = max - min || 1;
            ctx.font = '10px Arial';
            ctx.strokeStyle = '#d7dce0';
            ctx.fillStyle = '#626b73';
            for (let i = 0; i <= 3; i++) {
                const y = pad.top + plotH - plotH * i / 3;
                ctx.beginPath();
                ctx.moveTo(pad.left, y);
                ctx.lineTo(width - pad.right, y);
                ctx.stroke();
                ctx.textAlign = 'right';
                ctx.fillText((min + range * i / 3).toLocaleString('pt-BR', {
                    maximumFractionDigits: 1
                }), pad.left - 6, y + 3);
            }
            ctx.strokeStyle = '#7C5CAE';
            ctx.lineWidth = 2;
            ctx.beginPath();
            points.forEach((p, i) => {
                const x = pad.left + (points.length === 1 ? plotW / 2 : i * plotW / (points.length - 1));
                const y = pad.top + plotH - ((Number(p.value) - min) / range) * plotH;
                if (i === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            });
            ctx.stroke();
            ctx.fillStyle = '#5D3FA0';
            points.forEach((p, i) => {
                const x = pad.left + i * plotW / (points.length - 1);
                const y = pad.top + plotH - ((Number(p.value) - min) / range) * plotH;
                ctx.beginPath();
                ctx.arc(x, y, 2.5, 0, Math.PI * 2);
                ctx.fill();
            });
            const every = Math.max(1, Math.ceil(points.length / 8));
            points.forEach((p, i) => {
                if (i % every !== 0 && i !== points.length - 1) return;
                const x = pad.left + i * plotW / (points.length - 1);
                ctx.fillStyle = '#626b73';
                ctx.textAlign = 'center';
                ctx.fillText(p.label, x, height - 9);
            });
        }

        function drawAll() {
            drawBarChart('chart-hour', hourly);
            drawBarChart('chart-day', daily);
            const metricSelect = document.getElementById('sensor-select');
            const deviceSelect = document.getElementById('device-select');
            const selectedDevice = deviceSelect ? deviceSelect.value : Object.keys(sensorData)[0];
            drawLineChart('chart-sensor', sensorData[selectedDevice] || [], metricSelect ? metricSelect.value : 'eco2');
        }
        document.getElementById('sensor-select').addEventListener('change', drawAll);
        document.getElementById('device-select').addEventListener('change', drawAll);
        drawAll();
        window.addEventListener('resize', drawAll);
    </script>
</body>

</html>