<?php
// fetch_endpoints.php
// Execute scripts PHP do mesmo diretório e mostre o JSON gerado (não o código-fonte).
// Estratégia:
// 1) Se o arquivo existir localmente, tenta executá-lo via PHP-CLI (define $_GET antes de incluir).
// 2) Se PHP-CLI não estiver disponível ou opção for "HTTP", faz requisição HTTP para baseUrl.
// Evita usar file_get_contents() diretamente no arquivo local (isso exibiria o código fonte).

header("Content-Type: text/html; charset=utf-8");

$defaultInicio = '2024-12-13';
$defaultFim    = '2025-08-07';

// Valores do formulário
$dataInicio = $_GET['dataInicio'] ?? $defaultInicio;
$dataFim    = $_GET['dataFim'] ?? $defaultFim;
$baseUrl    = rtrim($_GET['baseUrl'] ?? 'http://localhost/EcoInsight-Integration-Platform/backend/PROJ_MABEL', '/');
$method     = $_GET['method'] ?? 'auto'; // 'auto'|'cli'|'http'
$filesParam = $_GET['files'] ?? []; // array de arquivos selecionados
$aggregate  = isset($_GET['aggregate']) && $_GET['aggregate'] === '1';

// Detecta arquivos get_*.php automaticamente no diretório atual
$availableFiles = glob(__DIR__ . DIRECTORY_SEPARATOR . 'get_*.php');
$files = array_map('basename', $availableFiles);

// Se não detectar, define uma lista padrão (opcional)
if (empty($files)) {
    $files = [
        'get_media.php',
        'get_te.php',
        'get_ti.php',
        'get_hi.php',
        'get_he.php',
        'get_ninho.php',
        'get_media_periodo.php'
    ];
}

// Verifica disponibilidade do PHP-CLI
function has_php_cli(): bool {
    static $checked = null;
    if ($checked !== null) return $checked;
    $output = null;
    $ret = null;
    // Use PHP binary detection
    exec('php -v 2>&1', $output, $ret);
    $checked = ($ret === 0);
    return $checked;
}

/**
 * Executa localmente via PHP-CLI: define $_GET e inclui o arquivo no subprocesso.
 * Retorna array com keys: ok, source ('cli'), content, error (se houver)
 */
function run_via_cli(string $localPath, string $dataInicio, string $dataFim): array {
    if (!file_exists($localPath)) {
        return ['ok' => false, 'error' => 'Arquivo não encontrado: ' . $localPath];
    }
    if (!has_php_cli()) {
        return ['ok' => false, 'error' => 'PHP-CLI não disponível no servidor.'];
    }

    // Monta querystring para $_GET no script incluído
    $qs = http_build_query(['dataInicio' => $dataInicio, 'dataFim' => $dataFim]);

    // Monta o comando: php -d display_errors=0 -r 'parse_str($argv[1], $_GET); include "/abs/path/to/file.php";' 'dataInicio=...'
    $phpCode = 'parse_str($argv[1], $_GET); $_SERVER["REQUEST_METHOD"]="GET"; include ' . var_export($localPath, true) . ';';
    $cmd = 'php -d display_errors=0 -r ' . escapeshellarg($phpCode) . ' ' . escapeshellarg($qs) . ' 2>&1';

    $output = [];
    $ret = 0;
    exec($cmd, $output, $ret);
    $content = implode("\n", $output);

    if ($ret !== 0) {
        return ['ok' => false, 'error' => 'Erro ao executar via CLI (exit ' . $ret . '). Saída: ' . $content];
    }
    return ['ok' => true, 'source' => 'cli', 'content' => $content];
}

/**
 * Faz requisição HTTP (cURL) para o endpoint remoto.
 * Retorna array com keys: ok, source ('http'), content, url, error (se houver)
 */
function run_via_http(string $baseUrl, string $file, string $dataInicio, string $dataFim): array {
    $url = $baseUrl . '/' . rawurlencode($file) . '?' . http_build_query(['dataInicio' => $dataInicio, 'dataFim' => $dataFim]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ["Accept: application/json"],
    ]);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp === false || $code >= 400) {
        return ['ok' => false, 'error' => "Erro HTTP $code: " . ($err ?: 'Resposta inválida'), 'url' => $url];
    }
    return ['ok' => true, 'source' => 'http', 'content' => $resp, 'url' => $url];
}

/**
 * Estratégia de execução por arquivo:
 * - Se método for 'cli' -> tenta CLI (se falhar, retorna erro)
 * - Se método for 'http' -> faz HTTP
 * - Se método for 'auto' -> tenta CLI (se não disponível, faz HTTP)
 */
function fetch_resource(string $file, string $dataInicio, string $dataFim, string $baseUrl, string $method): array {
    $localPath = __DIR__ . DIRECTORY_SEPARATOR . $file;

    if ($method === 'cli') {
        return run_via_cli($localPath, $dataInicio, $dataFim);
    }
    if ($method === 'http') {
        return run_via_http($baseUrl, $file, $dataInicio, $dataFim);
    }
    // auto
    if (file_exists($localPath) && has_php_cli()) {
        $res = run_via_cli($localPath, $dataInicio, $dataFim);
        if ($res['ok']) return $res;
        // se falhar, tente http como fallback
        $resHttp = run_via_http($baseUrl, $file, $dataInicio, $dataFim);
        if ($resHttp['ok']) return $resHttp;
        // retorna o erro mais explicativo
        return ['ok' => false, 'error' => 'CLI falhou: ' . ($res['error'] ?? '') . ' | HTTP fallback falhou: ' . ($resHttp['error'] ?? '')];
    } else {
        // arquivo não existe localmente ou php-cli ausente => usar HTTP
        return run_via_http($baseUrl, $file, $dataInicio, $dataFim);
    }
}

// ----- Processa submissão -----
$selectedFiles = is_array($filesParam) ? $filesParam : [];

$results = [];
if (!empty($selectedFiles)) {
    foreach ($selectedFiles as $f) {
        // segurança: só permita arquivos conhecidos detectados anteriormente
        if (!in_array($f, $files, true)) {
            $results[$f] = ['ok' => false, 'error' => 'Arquivo não permitido: ' . $f];
            continue;
        }
        $results[$f] = fetch_resource($f, $dataInicio, $dataFim, $baseUrl, $method);
    }
}

// ----- Saída HTML simples com formulário -----
?><!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Fetch Endpoints — executar arquivos do diretório</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; color: #222; }
    form { margin-bottom: 1rem; }
    .files { display:flex; flex-wrap:wrap; gap:.5rem; margin: .5rem 0 1rem 0; }
    .file-item { padding:.3rem .5rem; border:1px solid #ddd; border-radius:4px; background:#fafafa; }
    pre { background:#f5f5f5; padding:10px; border:1px solid #ddd; overflow:auto; max-height: 360px; }
    .error { color:crimson; font-weight:600; }
    .ok { color:green; font-weight:600; }
    .meta { color:#666; font-size:.9rem; }
    .small { font-size:.9rem; color:#666; }
  </style>
  <script>
    function toggleSelectAll(checked) {
      document.querySelectorAll('input[name="files[]"]').forEach(cb => cb.checked = checked);
    }
    function validateForm() {
      const start = document.getElementById('dataInicio').value;
      const end = document.getElementById('dataFim').value;
      if (!start || !end) { alert('Informe data início e data fim.'); return false; }
      if (start > end) { alert('Data início não pode ser maior que data fim.'); return false; }
      const any = Array.from(document.querySelectorAll('input[name="files[]"]')).some(cb => cb.checked);
      if (!any) { alert('Selecione ao menos um arquivo para executar.'); return false; }
      return true;
    }
  </script>
</head>
<body>
  <h2>Fetch Endpoints — executar arquivos do diretório</h2>
  <p class="small">Este script NÃO lê o código-fonte dos seus arquivos. Ele executa os scripts via PHP-CLI (recomendado quando disponível) ou solicita via HTTP para que o servidor web retorne o JSON correto.</p>

  <form method="get" onsubmit="return validateForm()">
    <label for="dataInicio">Data início:</label>
    <input type="date" id="dataInicio" name="dataInicio" value="<?php echo htmlspecialchars($dataInicio) ?>" required>
    <label for="dataFim">Data fim:</label>
    <input type="date" id="dataFim" name="dataFim" value="<?php echo htmlspecialchars($dataFim) ?>" required>
    <br><br>

    <label for="method">Método:</label>
    <select id="method" name="method">
      <option value="auto"<?php if ($method === 'auto') echo ' selected' ?>>Auto (CLI se disponível, senão HTTP)</option>
      <option value="cli"<?php if ($method === 'cli') echo ' selected' ?>>Executar via PHP-CLI (local)</option>
      <option value="http"<?php if ($method === 'http') echo ' selected' ?>>Executar via HTTP (webserver)</option>
    </select>

    <div style="margin-top:.6rem;">
      <label><input type="checkbox" name="aggregate" value="1" <?php echo $aggregate ? 'checked' : '' ?>> Agregar respostas em um único JSON para download</label>
    </div>

    <p style="margin-top:.6rem;">
      <strong>Base URL (fallback HTTP):</strong>
      <input type="text" name="baseUrl" value="<?php echo htmlspecialchars($baseUrl) ?>" size="50">
    </p>

    <div>
      <strong>Arquivos disponíveis:</strong>
      <div class="files">
        <?php foreach ($files as $f): ?>
          <label class="file-item"><input type="checkbox" name="files[]" value="<?php echo htmlspecialchars($f) ?>"
            <?php echo in_array($f, $selectedFiles ?? [], true) ? 'checked' : '' ?>> <?php echo htmlspecialchars($f) ?></label>
        <?php endforeach; ?>
      </div>
      <button type="button" onclick="toggleSelectAll(true)">Selecionar todos</button>
      <button type="button" onclick="toggleSelectAll(false)">Desmarcar todos</button>
    </div>

    <div style="margin-top:.8rem;">
      <button type="submit">Buscar</button>
      <button type="button" onclick="window.location.href=window.location.pathname">Limpar</button>
    </div>
  </form>

  <hr>
  <div class="meta">Diretório atual: <code><?php echo htmlspecialchars(__DIR__); ?></code></div>
  <div class="meta">PHP-CLI disponível: <strong><?php echo has_php_cli() ? 'Sim' : 'Não'; ?></strong></div>

  <?php if (!empty($results)): ?>
    <?php
      $aggregated = [];
      foreach ($results as $fileName => $res) {
          echo "<h3>" . htmlspecialchars($fileName) . "</h3>";
          if (!$res['ok']) {
              echo "<div class='error'>Erro: " . htmlspecialchars($res['error']) . "</div>";
              if (!empty($res['url'])) {
                  echo "<div class='small'>URL: <code>" . htmlspecialchars($res['url']) . "</code></div>";
              }
              echo "<hr>";
              continue;
          }

          $content = $res['content'];

          // Tenta decodificar JSON para pretty print
          $decoded = json_decode($content, true);
          if (json_last_error() === JSON_ERROR_NONE) {
              echo "<div class='ok'>Fonte: " . htmlspecialchars($res['source']) . "</div>";
              echo "<pre>" . htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . "</pre>";
              $aggregated[$fileName] = $decoded;
          } else {
              // Não é JSON -> mostra saída bruta (provavelmente HTML/erro)
              echo "<div class='small'>Fonte: " . htmlspecialchars($res['source']) . " — resposta não parece JSON (mostrando saída):</div>";
              echo "<pre>" . htmlspecialchars($content) . "</pre>";
              $aggregated[$fileName] = $content;
          }

          if (!empty($res['url'])) {
              echo "<div class='small'>URL remoto: <code>" . htmlspecialchars($res['url']) . "</code></div>";
          }

          echo "<hr>";
      }

      if ($aggregate && !empty($aggregated)) {
          $aggJson = json_encode([
              'periodo' => ['inicio' => $dataInicio, 'fim' => $dataFim],
              'fetched_at' => date('c'),
              'results' => $aggregated
          ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

          $dataUri = 'data:application/json;charset=utf-8,' . rawurlencode($aggJson);
          echo "<h3>JSON agregado</h3>";
          echo "<p><a download='aggregated_{$dataInicio}_to_{$dataFim}.json' href='{$dataUri}'>Baixar JSON agregado</a></p>";
          echo "<pre>" . htmlspecialchars($aggJson) . "</pre>";
      }
    ?>
  <?php endif; ?>

</body>
</html>