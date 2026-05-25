<?php
/**
 * Configuración SMTP para PHPMailer
 * Sprint 6 - Sistema de Correos
 */

// Cargar variables de entorno
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Configuración SMTP
return [
    'host'     => $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com',
    'port'     => $_ENV['SMTP_PORT'] ?? 587,
    'username' => $_ENV['SMTP_USER'] ?? 'your-email@gmail.com',
    'password' => $_ENV['SMTP_PASS'] ?? 'your-app-password',
    'from'     => $_ENV['SMTP_FROM'] ?? 'your-email@gmail.com',
    'from_name' => $_ENV['SMTP_FROM_NAME'] ?? 'SGIVPOS',
    'enabled'  => $_ENV['MAIL_ENABLED'] ?? true,
    'debug'    => $_ENV['APP_DEBUG'] ?? false,
];
?>
