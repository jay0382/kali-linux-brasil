<?php
// Define timezone padrão para evitar erros de hora
date_default_timezone_set('America/Sao_Paulo');

// Carrega variáveis do .env
$env = parse_ini_file(__DIR__ . '/.env');

// Banco de dados
define('DB_HOST', $env['DB_HOST']);
define('DB_NAME', $env['DB_NAME']);
define('DB_USER', $env['DB_USER']);
define('DB_PASS', $env['DB_PASS']);
define('DB_PORT', $env['DB_PORT']);

// E-mail
define('MAIL_HOST', $env['MAIL_HOST']);
define('MAIL_PORT', $env['MAIL_PORT']);
define('MAIL_USERNAME', $env['MAIL_USERNAME']);
define('MAIL_PASSWORD', $env['MAIL_PASSWORD']);
define('MAIL_FROM_NAME', $env['MAIL_FROM_NAME']);
