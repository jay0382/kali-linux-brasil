<?php
date_default_timezone_set('America/Sao_Paulo');

function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ipList = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ipList[0]);
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? 'IP desconhecido';
    }
}

// Função para verificar se o IP é da Meta (Facebook/Instagram)
function isMetaIP($ip) {
    // Lista de prefixos de IP conhecidos da Meta (Facebook/Instagram)
    $metaRanges = [
        '31.13.', '66.220.', '69.63.', '69.171.', '74.119.', 
        '102.132.', '103.4.', '129.134.', '157.240.', '173.252.',
        '179.60.', '185.60.', '204.15.', '209.18.', '2620:0:1c00:'
    ];
    
    foreach ($metaRanges as $range) {
        if (strpos($ip, $range) === 0) {
            return true;
        }
    }
    
    return false;
}

$logFile = __DIR__ . '/logs.txt';
if (!file_exists($logFile)) {
    file_put_contents($logFile, '');
    chmod($logFile, 0666);
}

// Captura informações sempre que a página é acessada (não apenas em POST)
$ip = getUserIP();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'User-Agent não disponível';
$serverTime = date('Y-m-d H:i:s');

// Consulta a API ip-api.com
$locationInfo = [];
$json = @file_get_contents("http://ip-api.com/json/{$ip}?fields=status,country,regionName,city,isp,lat,lon");
if ($json !== false) {
    $data = json_decode($json, true);
    if ($data && $data['status'] === 'success') {
        $locationInfo = $data;
    }
}

$log = "Data/Hora (SP): $serverTime\n";
$log .= "IP: $ip\n";
$log .= "User Agent: $userAgent\n";
$log .= "País: " . ($locationInfo['country'] ?? 'N/A') . "\n";
$log .= "Região: " . ($locationInfo['regionName'] ?? 'N/A') . "\n";
$log .= "Cidade: " . ($locationInfo['city'] ?? 'N/A') . "\n";
$log .= "ISP: " . ($locationInfo['isp'] ?? 'N/A') . "\n";
$log .= "Latitude: " . ($locationInfo['lat'] ?? 'N/A') . "\n";
$log .= "Longitude: " . ($locationInfo['lon'] ?? 'N/A') . "\n";
$log .= "-------------------------\n";

file_put_contents($logFile, $log, FILE_APPEND);

// Envia e-mail apenas se o IP não for da Meta
if (!isMetaIP($ip)) {
    $subject = "Novo acesso ao Hackers Brasil";
    $message = "Um usuário acessou sua página:\n\n" . $log;
    $headers = "From: no-reply@hackersbrasil.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail("portalhackersbrasil@gmail.com", $subject, $message, $headers);
}

// Processa requisições POST (dados do JavaScript)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $batteryLevel = $_POST['batteryLevel'] ?? 'Não informado';
    $jsTimezone = $_POST['timezone'] ?? 'Não informado';
    $deviceInfo = $_POST['deviceInfo'] ?? 'Não informado';
    
    // Adiciona informações do JavaScript ao log
    $jsLog = "Dispositivo (JS): $deviceInfo\n";
    $jsLog .= "Battery Level (JS): $batteryLevel\n";
    $jsLog .= "Timezone (JS): $jsTimezone\n";
    $jsLog .= "-------------------------\n";
    
    file_put_contents($logFile, $jsLog, FILE_APPEND);
    
    echo json_encode(['status' => 'ok']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hackers Brasil – Em Breve</title>
    <style>
        body {
            margin: 0;
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #0f0f0f, #1a1a1a);
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            text-align: center;
        }
        .container {
            max-width: 700px;
            padding: 2rem;
        }
        h1 {
            font-size: 3rem;
            color: #00ffae;
            margin-bottom: 1rem;
        }
        h2 {
            font-size: 1.5rem;
            color: #fff;
            margin-bottom: 2rem;
        }
        p {
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
        }
        ul {
            text-align: left;
            list-style: none;
            padding: 0;
            margin-bottom: 2rem;
        }
        ul li {
            padding: 0.5rem 0;
            font-size: 1.1rem;
            position: relative;
        }
        ul li::before {
            content: "✓";
            position: absolute;
            left: -25px;
            color: #00ffae;
        }
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background-color: #00ffae;
            color: #111;
            text-decoration: none;
            font-size: 1.2rem;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .btn:hover {
            background-color: #00d78f;
        }
        footer {
            margin-top: 3rem;
            font-size: 0.9rem;
            color: #888;
        }

        /* Modal */
        #browserModal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        .modal-content {
            background: #111;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            max-width: 350px;
            color: #fff;
            position: relative;
            border: 2px solid #00ffae;
            border-radius: 20px;
        }
        .modal-content h3 {
            color: #00ffae;
            margin-bottom: 1rem;
        }
        /* Botão X */
        .close {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 1.5rem;
            color: #aaa;
            cursor: pointer;
            transition: color 0.3s;
        }
        .close:hover {
            color: #fff;
        }
        
        /* Loading indicator (inicialmente invisível) */
        #loadingIndicator {
            display: none;
            position: fixed;
            top: 20px;
            right: 20px;
            background: #00ffae;
            color: #000;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            z-index: 10000;
        }
    </style>
</head>
<body>
    <div id="loadingIndicator">Coletando dados...</div>
    
    <div class="container">
        <h1>Em Breve!!</h1>
        <h2>Preparando algo inovador em segurança digital e tecnologia. Fique ligado!</h2>

        <p>Esta é uma prévia do nosso futuro portal, onde você encontrará conteúdos pensados para entusiastas e profissionais da área de segurança digital.</p>

        <ul>
            <li>Ferramentas de análise de IP e links</li>
            <li>Tutoriais de segurança digital</li>
            <li>Conteúdos educativos e vídeos exclusivos</li>
            <li>Dicas de proteção e boas práticas online</li>
            <li>Guias de exploração ética e hacking responsável</li>
        </ul>

        <p>Nosso site está em desenvolvimento, mas já preparamos esta prévia para você conhecer o que está por vir. Aproveite para explorar e ficar por dentro das novidades!</p>

        <a href="public/index.php" class="btn">Confira a prévia</a>

        <p style="margin-top:2rem; font-size:0.95rem; color:#aaa;">
            Observação: esta página é apenas uma apresentação do projeto. Conteúdos completos serão liberados em breve.
        </p>

        <footer>
            Desenvolvido por Jay Evaristo | 2025
        </footer>
    </div>

    <!-- Modal de aviso -->
    <div id="browserModal">
       <div class="modal-content">
         <span class="close">&times;</span>
         <h3>Atenção!</h3>
         <p>O site está em desenvolvimento, mas você pode ver uma prévia!</p>
       </div>
    </div>

    <script>
        // Mostra indicador de carregamento
        document.getElementById('loadingIndicator').style.display = 'block';
        
        // Coleta informações do dispositivo
        const deviceInfo = navigator.platform + ' - ' + navigator.userAgent;
        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        const screenInfo = `Resolução: ${screen.width}x${screen.height}, Profundidade: ${screen.colorDepth} bits`;
        
        // Tenta obter o nível da bateria
        let batteryLevel = 'Não suportado';
        if (navigator.getBattery) {
            navigator.getBattery().then(function(battery) {
                batteryLevel = Math.round(battery.level * 100) + '%';
                
                // Envia os dados para o servidor
                sendDataToServer(batteryLevel);
            }).catch(function() {
                // Em caso de erro, envia sem informação de bateria
                sendDataToServer(batteryLevel);
            });
        } else {
            // Envia os dados mesmo sem informação de bateria
            sendDataToServer(batteryLevel);
        }
        
        function sendDataToServer(batteryLevel) {
            const formData = new FormData();
            formData.append('batteryLevel', batteryLevel);
            formData.append('timezone', timezone);
            formData.append('deviceInfo', deviceInfo + ' | ' + screenInfo);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            }).then(response => response.json())
            .then(data => {
                // Esconde o indicador de carregamento após sucesso
                document.getElementById('loadingIndicator').style.display = 'none';
            }).catch(error => {
                console.error('Erro:', error);
                document.getElementById('loadingIndicator').style.display = 'none';
            });
        }

        // Abre o modal automaticamente
        document.getElementById("browserModal").style.display = "flex";

        // Fecha o modal ao clicar no X
        document.querySelector(".close").onclick = function() {
            document.getElementById("browserModal").style.display = "none";
        }

        // Verifica se está em app do Facebook ou Instagram
        const ua = navigator.userAgent || navigator.vendor || window.opera;
        const isFBApp = ua.includes("FBAN") || ua.includes("FBAV");
        const isIGApp = ua.includes("Instagram");

        if (isFBApp || isIGApp) {
            const modal = document.getElementById('browserModal');
            modal.style.display = 'flex';
        }
    </script>
</body>
</html>
