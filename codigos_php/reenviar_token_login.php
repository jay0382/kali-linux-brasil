<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('America/Sao_Paulo');

require_once 'conexao.php';

// =========================
// VALIDAÇÃO DOS DADOS
// =========================
$usuario_input = trim($_POST['usuario'] ?? '');
$ip = $_SERVER['REMOTE_ADDR'] ?? 'desconhecido';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido';

function getSistemaOperacional($ua){
    $ua = substr($ua, 0, 500);
    if (stripos($ua, 'Windows') !== false) return 'Windows';
    if (stripos($ua, 'Linux') !== false) return 'Linux';
    if (stripos($ua, 'Mac') !== false) return 'MacOS';
    if (stripos($ua, 'Android') !== false) return 'Android';
    if (stripos($ua, 'iPhone') !== false) return 'iOS';
    return 'Desconhecido';
}
$sistema = getSistemaOperacional($user_agent);

// ✅ VALIDAÇÃO DE ENTRADA
if (empty($usuario_input)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'E-mail ou usuário é obrigatório.']);
    exit;
}

if (strlen($usuario_input) > 255 || !preg_match('/^[a-zA-Z0-9@._-]+$/', $usuario_input)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Usuário inválido.']);
    exit;
}

// =========================
// BUSCA USUÁRIO
// =========================
try {
    $stmt = $conn->prepare("SELECT id, usuario, email, ativo FROM usuarios WHERE (usuario = :usuario OR email = :usuario) AND ativo = 1 LIMIT 1");
    $stmt->execute(['usuario' => $usuario_input]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        sleep(1); // ✅ PROTEÇÃO CONTRA TIMING ATTACKS
        echo json_encode(['status' => 'erro', 'mensagem' => 'Se um usuário com este e-mail existir, um token será enviado.']);
        exit;
    }
    
} catch (Exception $e) {
    error_log("Erro ao buscar usuário para reenvio: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro interno. Tente novamente.']);
    exit;
}

// =========================
// INVALIDA TOKENS ANTERIORES
// =========================
try {
    $stmt = $conn->prepare("UPDATE tokens_login SET used = 1 WHERE usuario_id = :uid AND used = 0");
    $stmt->execute(['uid' => $user['id']]);
    
} catch (Exception $e) {
    error_log("Erro ao invalidar tokens antigos: " . $e->getMessage());
    // Não quebra o fluxo, continua
}

// =========================
// GERA NOVO TOKEN
// =========================
try {
    $token = strval(random_int(100000, 999999));
    $validade = date('Y-m-d H:i:s', strtotime('+30 minutes'));

    $stmt = $conn->prepare("
        INSERT INTO tokens_login (usuario_id, token_hash, validade, ip_origin, navegador, sistema_operacional)
        VALUES (:usuario_id, :token_hash, :validade, :ip, :navegador, :sistema_operacional)
    ");
    $stmt->execute([
        'usuario_id' => $user['id'],
        'token_hash' => password_hash($token, PASSWORD_DEFAULT),
        'validade' => $validade,
        'ip' => $ip,
        'navegador' => $user_agent,
        'sistema_operacional' => $sistema
    ]);

} catch (Exception $e) {
    error_log("Erro ao gerar novo token: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao gerar token. Tente novamente.']);
    exit;
}

// =========================
// ENVIA TOKEN POR E-MAIL
// =========================
require_once 'enviar_token_login.php';
$emailEnviado = enviarTokenLogin($user['email'], $user['usuario'], $token);

if ($emailEnviado) {
    echo json_encode(['status' => 'sucesso', 'mensagem' => 'Novo token enviado para seu e-mail.']);
} else {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro ao enviar token. Tente novamente.']);
}
?>
