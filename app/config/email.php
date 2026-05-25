<?php
/**
 * Configuración de Correos Electrónicos
 * SGIVPOS - MyC El Puente
 *
 * INSTRUCCIONES:
 * 1. Crea un App Password de Gmail en: https://myaccount.google.com/apppasswords
 *    (Requiere tener activada la verificación en 2 pasos)
 * 2. Reemplaza los valores de SMTP_USER y SMTP_PASS abajo (o usa variables de entorno)
 * 3. Para Sprint 8: cuando entregues, BORRA el App Password desde Google y haz captura.
 */

// Soporte de variables de entorno (recomendado en producción)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($k, $v) = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

return [
    'smtp_host'  => $_ENV['SMTP_HOST']      ?? 'smtp.gmail.com',
    'smtp_port'  => (int)($_ENV['SMTP_PORT'] ?? 587),
    'smtp_user'  => $_ENV['SMTP_USER']      ?? 'tucorreo@gmail.com',
    'smtp_pass'  => $_ENV['SMTP_PASS']      ?? 'reemplaza_con_app_password_16_chars',
    'from_email' => $_ENV['SMTP_FROM']      ?? ($_ENV['SMTP_USER'] ?? 'tucorreo@gmail.com'),
    'from_name'  => $_ENV['SMTP_FROM_NAME'] ?? 'SGIVPOS - MyC El Puente',

    // URL pública de la app (cambiar al deployar en Sprint 8)
    'app_url'    => $_ENV['APP_URL']        ?? 'http://localhost:8081',

    // Activar/desactivar correos globalmente (útil para entornos sin SMTP)
    'enabled'    => filter_var($_ENV['MAIL_ENABLED'] ?? 'true', FILTER_VALIDATE_BOOLEAN),
];
