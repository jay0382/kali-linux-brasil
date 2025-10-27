<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
date_default_timezone_set('America/Sao_Paulo');

require_once 'conexao.php';

// =========================
// VALIDAÇÃO DOS DADOS DE ENTRADA
// =========================
$usuario_input = trim($_POST['usuario'] ?? '');
$token_input = trim($_POST['token'] ?? '');
$ip = $_SERVER['REMOTE_ADDR'] ?? 'desconhecido';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconhecido';

// ✅ VALIDAÇÃO RIGOROSA
if (empty($usuario_input) || empty($token_input)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Dados incompletos.']);
    exit;
}

// ✅ VALIDA TOKEN - APENAS NÚMEROS, EXATAMENTE 6 DÍGITOS
if (!preg_match('/^\d{6}$/', $token_input)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Token inválido.']);
    exit;
}

// ✅ VALIDA USUÁRIO/EMAIL - FORMATO BÁSICO
if (strlen($usuario_input) > 255 || !preg_match('/^[a-zA-Z0-9@._-]+$/', $usuario_input)) {
    echo json_encode(['status' => 'erro', 'mensagem' => 'Usuário inválido.']);
    exit;
}

function getSistemaOperacional($ua){
    $ua = substr($ua, 0, 500); // ✅ LIMITA TAMANHO
    if (stripos($ua, 'Windows') !== false) return 'Windows';
    if (stripos($ua, 'Linux') !== false) return 'Linux';
    if (stripos($ua, 'Mac') !== false) return 'MacOS';
    if (stripos($ua, 'Android') !== false) return 'Android';
    if (stripos($ua, 'iPhone') !== false) return 'iOS';
    return 'Desconhecido';
}
$sistema = getSistemaOperacional($user_agent);

// =========================
// BUSCA USUÁRIO COM PROTEÇÃO CONTRA TIMING ATTACKS
// =========================
try {
    $stmt = $conn->prepare("SELECT id, usuario, email FROM usuarios WHERE (usuario = :usuario OR email = :usuario) AND ativo = 1 LIMIT 1");
    $stmt->execute(['usuario' => $usuario_input]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // ✅ MESMO TEMPO DE RESPOSTA USUÁRIO EXISTE/NÃO EXISTE
    if (!$user) {
        sleep(1); // ✅ DIFICULTA TIMING ATTACKS
        echo json_encode(['status' => 'erro', 'mensagem' => 'Token inválido ou expirado.']); // ✅ MENSAGEM GENÉRICA
        exit;
    }
    
    $usuario_id = $user['id'];
    
} catch (Exception $e) {
    error_log("Erro ao buscar usuário: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro interno. Tente novamente.']);
    exit;
}

// =========================
// BUSCA E VALIDA TOKEN COM PROTEÇÃO
// =========================
try {
    $stmt = $conn->prepare("SELECT id, token_hash, used, validade FROM tokens_login WHERE usuario_id = :uid AND used = 0 AND validade >= NOW() ORDER BY id DESC LIMIT 1");
    $stmt->execute(['uid' => $usuario_id]);
    $token_row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // ✅ MESMO TEMPO DE RESPOSTA TOKEN VÁLIDO/INVÁLIDO
    if (!$token_row) {
        sleep(1);
        echo json_encode(['status' => 'erro', 'mensagem' => 'Token inválido ou expirado.']);
        exit;
    }
    
    // ✅ VERIFICA SE TOKEN JÁ FOI USADO (DUPLA VERIFICAÇÃO)
    if ($token_row['used'] == 1) {
        sleep(1);
        echo json_encode(['status' => 'erro', 'mensagem' => 'Token já utilizado.']);
        exit;
    }
    
    // ✅ VALIDA TOVERIFICA TOKEN COM password_verify
    if (!password_verify($token_input, $token_row['token_hash'])) {
        sleep(1);
        
        // ✅ LOG DE TENTATIVA DE TOKEN INVÁLIDO
        try {
            $stmt_log = $conn->prepare("
                INSERT INTO tentativas_login 
                (user_identifier, user_id, ip, navegador, sistema_operacional, type, details)
                VALUES (:user_identifier, :user_id, :ip, :navegador, :sistema_operacional, 'TOKEN_INVALID', :details)
            ");
            $stmt_log->execute([
                'user_identifier' => $usuario_input,
                'user_id' => $usuario_id,
                'ip' => $ip,
                'navegador' => substr($user_agent, 0, 500),
                'sistema_operacional' => $sistema,
                'details' => json_encode(['token_tentado' => $token_input])
            ]);
        } catch (Exception $e) {
            error_log("Erro ao logar tentativa de token: " . $e->getMessage());
        }
        
        echo json_encode(['status' => 'erro', 'mensagem' => 'Token inválido ou expirado.']);
        exit;
    }
    
} catch (Exception $e) {
    error_log("Erro ao validar token: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro interno. Tente novamente.']);
    exit;
}

// =========================
// TOKEN VÁLIDO - MARCA COMO USADO E CRIA SESSÃO
// =========================
try {
    // ✅ TRANSACTION PARA EVITAR RACE CONDITIONS
    $conn->beginTransaction();
    
    // MARCA TOKEN COMO USADO
    $stmt = $conn->prepare("UPDATE tokens_login SET used = 1, used_at = NOW() WHERE id = :id");
    $stmt->execute(['id' => $token_row['id']]);
    
    // ✅ INVALIDA OUTROS TOKENS PENDENTES DO MESMO USUÁRIO
    $stmt = $conn->prepare("UPDATE tokens_login SET used = 1 WHERE usuario_id = :uid AND used = 0 AND id != :id");
    $stmt->execute(['uid' => $usuario_id, 'id' => $token_row['id']]);
    
    // BUSCA DADOS ATUALIZADOS DO USUÁRIO
    $stmt = $conn->prepare("SELECT id, usuario, email, ativo FROM usuarios WHERE id = :id AND ativo = 1");
    $stmt->execute(['id' => $usuario_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user_data) {
        throw new Exception("Usuário não encontrado ou inativo");
    }
    
    // ✅ CRIA SESSÃO SEGURA
    session_regenerate_id(true); // ✅ PREVINE SESSION FIXATION
    
    $_SESSION['usuario_id'] = $user_data['id'];
    $_SESSION['usuario_nome'] = $user_data['usuario'];
    $_SESSION['usuario_email'] = $user_data['email'];
    $_SESSION['logado'] = true;
    $_SESSION['login_time'] = time();
    $_SESSION['ip'] = $ip;
    $_SESSION['user_agent'] = md5($user_agent); // ✅ HASH PARA VERIFICAÇÃO
    
    // ✅ ATUALIZA USUÁRIOS ONLINE (SE A TABELA EXISTIR)
try {
    // Remove usuário antigo se existir
    $stmt_online = $conn->prepare("DELETE FROM usuarios_online WHERE usuario_id = :uid");
    $stmt_online->execute(['uid' => $usuario_id]);
    
    // Insere novo registro COM usuario e usuario_id
    $stmt_online = $conn->prepare("INSERT INTO usuarios_online (usuario_id, usuario, ip, navegador, sistema_operacional, conectado_em, ultima_atividade) VALUES (:uid, :usuario, :ip, :nav, :sis, NOW(), NOW())");
    $stmt_online->execute([
        'uid' => $usuario_id,
        'usuario' => $user_data['usuario'],
        'ip' => $ip,
        'nav' => substr($user_agent, 0, 500),
        'sis' => $sistema
    ]);
    
    error_log("✅ usuarios_online atualizado: " . $user_data['usuario']);
    
} catch (Exception $e) {
    // Ignora erro se tabela não existir
    error_log("Aviso: Tabela usuarios_online não existe ou erro: " . $e->getMessage());
}

$conn->commit();
    
    // ✅ RESPOSTA DE SUCESSO
    echo json_encode(['status' => 'sucesso', 'mensagem' => 'Login concluído com sucesso.']);
    
} catch (Exception $e) {
    $conn->rollBack();
    error_log("Erro ao processar token válido: " . $e->getMessage());
    echo json_encode(['status' => 'erro', 'mensagem' => 'Erro interno. Tente novamente.']);
}
?>
