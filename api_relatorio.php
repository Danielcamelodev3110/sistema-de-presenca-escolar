<?php
header('Content-Type: application/json');

// Recebe os parâmetros enviados via GET
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : null;
$data_fim    = isset($_GET['data_fim']) ? $_GET['data_fim'] : null;

if (!$data_inicio || !$data_fim) {
    echo json_encode(["sucesso" => false, "mensagem" => "Por favor, informe a data de início e a data de fim."]);
    exit;
}

// Credenciais do InfinityFree
$host = 'sql207.infinityfree.com';
$db   = 'if0_42703980_escola_nfc';
$user = 'if0_42703980';
$pass = 'Isadan001';
$port = '3306';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Consulta que traz todos os alunos, a contagem de presenças e o status no período informado
    $sql = "SELECT 
                a.id,
                a.nome,
                COUNT(f.id) AS total_presencas,
                IF(COUNT(f.id) > 0, 'Presente', 'Ausente') AS status
            FROM alunos a
            LEFT JOIN frequencia f 
                ON a.id = f.aluno_id 
                AND DATE(f.data_presenca) BETWEEN :data_inicio AND :data_fim
            GROUP BY a.id, a.nome
            ORDER BY a.nome ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'data_inicio' => $data_inicio,
        'data_fim'    => $data_fim
    ]);

    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "sucesso" => true,
        "dados" => $resultados
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Erro ao gerar o relatório: " . $e->getMessage()
    ]);
}
?>