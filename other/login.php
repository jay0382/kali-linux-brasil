<?php
session_start();
require_once 'conexao.php';

header('Content-Type: application/json');

$usuario_input = $_POST['usuario'] ?? '';
$senha_input   = $_POST['senha'] ?? '';
$manter_logado = $_POST['manterLogado'] ?? 0;

if (empty($usuario_input) || empty($senha_input)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Preencha todos os campos.']);
    exit;
}

// Busca o usuário
$sql = "SELECT * FROM usuarios WHERE email = :input OR usuario = :input LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->execute(['input' => $usuario_input]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if ($usuario && password_verify($senha_input, $usuario['senha_hash'])) {

    // Dados do dispositivo
    $ip = $_SERVER['REMOTE_ADDR'];
    $navegador = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido';

    function getSistemaOperacional($ua) {
        if (stripos($ua, 'Windows') !== false) return 'Windows';
        if (stripos($ua, 'Linux') !== false) return 'Linux';
        if (stripos($ua, 'Mac') !== false) return 'MacOS';
        if (stripos($ua, 'Android') !== false) return 'Android';
        if (stripos($ua, 'iPhone') !== false) return 'iOS';
        return 'Desconhecido';
    }

    $sistema = getSistemaOperacional($navegador);

    // Insere na tabela usuarios_online com status "online"
    $sql_insert = "INSERT INTO usuarios_online (usuario_id, usuario, ip, sistema_operacional, navegador, data_hora_login, ultima_atividade, status)
                   VALUES (:usuario_id, :usuario, :ip, :sistema, :navegador, NOW(), NOW(), 'online')
                   RETURNING id";

    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->execute([
        'usuario_id' => $usuario['id'],
        'usuario'    => $usuario['usuario'],
        'ip'         => $ip,
        'sistema'    => $sistema,
        'navegador'  => $navegador
    ]);

    $online = $stmt_insert->fetch(PDO::FETCH_ASSOC);
    $online_id = $online['id'];

    // Cria a sessão
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario']    = $usuario['usuario'];
    $_SESSION['online_id']  = $online_id;

    // Retorna resposta JSON para o frontend
    echo json_encode([
        'status' => 'online',
        'mensagem' => 'Login realizado com sucesso.'
    ]);

} else {
    echo json_encode(['status' => 'invalido']);
}
?>
