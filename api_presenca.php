<?php
header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(0);

$dadosJson = file_get_contents('php://input');
$dados = json_decode($dadosJson, true);

$nfc_uid = $_REQUEST['nfc_uid'] ?? $dados['nfc_uid'] ?? null;

if (!$nfc_uid) {
    echo json_encode(["sucesso" => false, "mensagem" => "UID NFC não recebido."]);
    exit;
}

$host = 'sql207.infinityfree.com';
$db   = 'if0_42703980_escola_nfc';
$user = 'if0_42703980';
$pass = 'Isadan001';
$port = '3306';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT id, nome FROM alunos WHERE nfc_uid = :uid");
    $stmt->execute(['uid' => $nfc_uid]);
    $aluno = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($aluno) {
        $stmtInsert = $pdo->prepare("INSERT INTO frequencia (aluno_id, data_presenca) VALUES (:aluno_id, NOW())");
        $stmtInsert->execute(['aluno_id' => $aluno['id']]);

        echo json_encode([
            "sucesso" => true,
            "aluno" => $aluno['nome'],
            "mensagem" => "Presença registrada com sucesso."
        ]);
    } else {
        echo json_encode([
            "sucesso" => false,
            "mensagem" => "Tag NFC não cadastrada no sistema."
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        "sucesso" => false,
        "mensagem" => "Erro no banco de dados: " . $e->getMessage()
    ]);
}
?>