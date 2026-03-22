  <?php
  // Temperatura interna da colmeia -> ti
  // Definindo os cabeçalhos CORS
  header("Access-Control-Allow-Origin: *");
  header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
  header("Access-Control-Allow-Headers: Content-Type");

  include '../conecta_bd.php';

  try {
    // Conexão com o banco
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Pega as datas do GET
    $dataInicio = $_GET['dataInicio'] ?? $_GET['inicio'] ?? null;
    $dataFim    = $_GET['dataFim']    ?? $_GET['fim']    ?? null;

    if (!$dataInicio || !$dataFim) {
      echo json_encode(["error" => "Informe 'dataInicio' e 'dataFim' (ex: Data inicial: 2024-12-13 && Data final: 2025-08-07)"]);
      exit;
    }
    
    $sql = 'SELECT 
            dataInclusao,
            horaInclusao,
            ti
        FROM LEITURAMABEL
        WHERE dataInclusao BETWEEN :dataInicio AND :dataFim
        ORDER BY dataInclusao ASC, horaInclusao ASC';


    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':dataInicio', $dataInicio);
    $stmt->bindParam(':dataFim', $dataFim);
    $stmt->execute();

    $result = [];
    
    // Monta o array com datahora e he
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $result[] = [
        "dataInclusao" => $row["dataInclusao"],
        "horaInclusao" => $row["horaInclusao"],
        "ti" => isset($row["ti"]) ? (float)$row["ti"] : null
      ];
    }

    // Retorna o JSON formatado
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["series" => $result], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

  } catch(PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
  }
  ?>