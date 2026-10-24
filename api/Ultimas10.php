<?php
include("../backend/conecta_bd.php");

// ==================================================
// CONEXÃO COM O BANCO
// ==================================================

try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $conexao = $pdo;
    } elseif (isset($conn) && $conn instanceof PDO) {
        $conexao = $conn;
    } else {
        throw new Exception(
            "Não encontrei uma conexão PDO chamada \$pdo ou \$conn."
        );
    }

    // ==================================================
    // 1. RESUMO GERAL DO BANCO
    // ==================================================

    $sqlResumo = "
        SELECT
            COUNT(*) AS total_registros,
            MAX(dataleitura) AS ultima_data,
            MAX(idleituraptqa) AS maior_id,
            SUM(dataleitura IS NULL) AS datas_nulas,
            SUM(dataleitura = '1970-01-01') AS datas_em_1970
        FROM leituraptqa
    ";

    $stmtResumo = $conexao->query($sqlResumo);
    $resumo = $stmtResumo->fetch(PDO::FETCH_ASSOC);

    // ==================================================
    // 2. ÚLTIMAS 20 LEITURAS
    // ==================================================

    $sqlLeituras = "
        SELECT
            idleituraptqa,
            dataleitura,
            horaleitura,
            eco2,
            tvoc,
            temperatura,
            umidade,
            pressao,
            aqi
        FROM leituraptqa
        ORDER BY
            dataleitura DESC,
            horaleitura DESC,
            idleituraptqa DESC
        LIMIT 20
    ";

    $stmtLeituras = $conexao->query($sqlLeituras);
    $leituras = $stmtLeituras->fetchAll(PDO::FETCH_ASSOC);

    // ==================================================
    // 3. QUANTIDADE DE LEITURAS POR DIA
    // ÚLTIMOS 60 DIAS
    // ==================================================

    $sqlDiario = "
        SELECT
            dataleitura,
            COUNT(*) AS quantidade_leituras,
            MIN(horaleitura) AS primeira_leitura,
            MAX(horaleitura) AS ultima_leitura
        FROM leituraptqa
        WHERE dataleitura >= CURDATE() - INTERVAL 60 DAY
        GROUP BY dataleitura
        ORDER BY dataleitura DESC
    ";

    $stmtDiario = $conexao->query($sqlDiario);
    $diario = $stmtDiario->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    die(
        "Erro no diagnóstico: " .
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        )
    );
}

// ==================================================
// FUNÇÃO PARA EXIBIR VALORES COM SEGURANÇA
// ==================================================

function h($valor) {
    return htmlspecialchars(
        $valor === null ? 'NULL' : (string)$valor,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Diagnóstico PTQA</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 25px;
            color: #1e293b;
        }

        .container {
            max-width: 1400px;
            margin: auto;
        }

        .painel {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 4px 15px #0001;
        }

        h1, h2 {
            color: #166534;
        }

        .resumo {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .indicador {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            padding: 16px;
            border-radius: 8px;
        }

        .indicador span {
            display: block;
            color: #475569;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .indicador strong {
            font-size: 20px;
            overflow-wrap: anywhere;
        }

        .tabela {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th, td {
            padding: 10px;
            border: 1px solid #e2e8f0;
            text-align: left;
            white-space: nowrap;
        }

        th {
            background: #166534;
            color: white;
        }

        tr:nth-child(even) {
            background: #f8fafc;
        }

        .aviso {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            padding: 14px;
            border-radius: 8px;
            margin-top: 15px;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="painel">
        <h1>Diagnóstico do PTQA</h1>
        <p>
            Consulta somente de leitura para verificar o estado
            dos registros armazenados no banco.
        </p>
    </div>

    <!-- RESUMO DO BANCO -->

    <div class="painel">
        <h2>1. Resumo geral</h2>

        <div class="resumo">

            <div class="indicador">
                <span>Total de registros</span>
                <strong><?= h($resumo['total_registros']) ?></strong>
            </div>

            <div class="indicador">
                <span>Última data registrada</span>
                <strong><?= h($resumo['ultima_data']) ?></strong>
            </div>

            <div class="indicador">
                <span>Maior ID</span>
                <strong><?= h($resumo['maior_id']) ?></strong>
            </div>

            <div class="indicador">
                <span>Datas nulas</span>
                <strong><?= h($resumo['datas_nulas']) ?></strong>
            </div>

            <div class="indicador">
                <span>Registros com data em 1970</span>
                <strong><?= h($resumo['datas_em_1970']) ?></strong>
            </div>

        </div>

        <div class="aviso">
            A data mais recente considera apenas a coluna
            <code>dataleitura</code>. Ela não comprova, sozinha,
            o momento em que o registro foi inserido no banco.
        </div>
    </div>

    <!-- ÚLTIMAS LEITURAS -->

    <div class="painel">
        <h2>2. Últimas 20 leituras</h2>

        <?php if (!empty($leituras)): ?>

            <div class="tabela">
                <table>
                    <thead>
                        <tr>
                            <?php foreach (array_keys($leituras[0]) as $coluna): ?>
                                <th><?= h($coluna) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($leituras as $linha): ?>
                            <tr>
                                <?php foreach ($linha as $valor): ?>
                                    <td><?= h($valor) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p>Nenhuma leitura encontrada na tabela.</p>

        <?php endif; ?>
    </div>

    <!-- LEITURAS POR DIA -->

    <div class="painel">
        <h2>3. Leituras por dia — últimos 60 dias</h2>

        <?php if (!empty($diario)): ?>

            <div class="tabela">
                <table>
                    <thead>
                        <tr>
                            <?php foreach (array_keys($diario[0]) as $coluna): ?>
                                <th><?= h($coluna) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($diario as $linha): ?>
                            <tr>
                                <?php foreach ($linha as $valor): ?>
                                    <td><?= h($valor) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p>
                Nenhum registro encontrado no período consultado.
            </p>

        <?php endif; ?>
    </div>

</div>

</body>
</html>