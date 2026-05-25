<?php
/**
 * Email Helper - Wrapper de PHPMailer
 * Sprint 6 - Sistema de Correos
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$phpmailerBase = __DIR__ . '/../lib/PHPMailer/src/';
if (!is_dir($phpmailerBase)) {
    $phpmailerBase = __DIR__ . '/../public/lib/PHPMailer/src/';
}

$phpmailerFiles = [
    $phpmailerBase . 'PHPMailer.php',
    $phpmailerBase . 'SMTP.php',
    $phpmailerBase . 'Exception.php',
];

foreach ($phpmailerFiles as $phpmailerFile) {
    if (file_exists($phpmailerFile)) {
        require_once $phpmailerFile;
    } else {
        error_log('[EmailHelper] PHPMailer no encontrado: ' . $phpmailerFile);
    }
}

/**
 * Función para enviar correos
 * 
 * @param string $destinatario Email del destinatario
 * @param string $asunto Asunto del correo
 * @param string $cuerpo Cuerpo HTML del correo
 * @param array $cc Array de emails para CC (opcional)
 * @param array $bcc Array de emails para BCC (opcional)
 * @return bool Verdadero si se envió exitosamente
 */
function enviarCorreo($destinatario, $asunto, $cuerpo, $cc = [], $bcc = []) {
    $config = require dirname(__DIR__) . '/config/email.php';
    
    // Si está deshabilitado el envío de correos, solo loguear
    if (!$config['enabled']) {
        error_log("Email deshabilitado - Destinatario: $destinatario, Asunto: $asunto");
        return true;
    }

    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        error_log("PHPMailer no disponible. No se enviará correo a $destinatario.");
        return false;
    }
    
    try {
        $mail = new PHPMailer(true);
        
        // Configuración del servidor
        $mail->SMTPDebug = $config['debug'] ? 2 : 0;
        $mail->isSMTP();
        $mail->Host       = $config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['username'];
        $mail->Password   = $config['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $config['port'];
        $mail->CharSet    = 'UTF-8';
        
        // Configuración de remitente
        $mail->setFrom($config['from'], $config['from_name']);
        $mail->addAddress($destinatario);
        
        // CC y BCC
        if (is_array($cc) && count($cc) > 0) {
            foreach ($cc as $email) {
                $mail->addCC($email);
            }
        }
        
        if (is_array($bcc) && count($bcc) > 0) {
            foreach ($bcc as $email) {
                $mail->addBCC($email);
            }
        }
        
        // Contenido
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $cuerpo;
        $mail->AltBody = strip_tags($cuerpo); // Versión sin HTML
        
        // Enviar
        $mail->send();
        
        error_log("Correo enviado a: $destinatario - Asunto: $asunto");
        return true;
        
    } catch (Exception $e) {
        error_log("Error al enviar correo: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Template de correo - Recuperación de contraseña
 */
function plantillaRecuperacionPassword($nombre, $url_reset) {
    return "
    <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #4A5568; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                .button { display: inline-block; background-color: #4A5568; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { background-color: #ecf0f1; padding: 10px; text-align: center; font-size: 12px; color: #666; }
                .warning { color: #c0392b; font-size: 12px; margin-top: 10px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔐 Recuperar Contraseña</h1>
                </div>
                <div class='content'>
                    <p>Hola <strong>$nombre</strong>,</p>
                    <p>Recibimos una solicitud para recuperar tu contraseña en <strong>SGIVPOS</strong>.</p>
                    <p>Haz clic en el botón de abajo para establecer una nueva contraseña:</p>
                    <a href='$url_reset' class='button'>Restablecer Contraseña</a>
                    <p>Si no solicitaste esto, ignora este correo. Tu contraseña no será modificada sin tu acción.</p>
                    <p class='warning'>⚠️ Este enlace expirará en 1 hora.</p>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 SGIVPOS - MyC El Puente | Mangueras y Conexiones Hidráulicas</p>
                </div>
            </div>
        </body>
    </html>
    ";
}

/**
 * Template de correo - Bienvenida cliente nuevo
 */
function plantillaBienvenidaCliente($nombre, $email) {
    return "
    <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #27ae60; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                .features { list-style: none; }
                .features li { padding: 8px 0; }
                .features li:before { content: '✓ '; color: #27ae60; font-weight: bold; }
                .footer { background-color: #ecf0f1; padding: 10px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>¡Bienvenido a SGIVPOS!</h1>
                </div>
                <div class='content'>
                    <p>Hola <strong>$nombre</strong>,</p>
                    <p>Tu cuenta ha sido creada exitosamente. Ya puedes acceder a nuestra tienda en línea.</p>
                    <p><strong>Tu usuario:</strong> $email</p>
                    <p><strong>Acceder a la tienda:</strong> <a href='" . ($_ENV['APP_URL'] ?? 'http://localhost:8081') . "/public/login.php'>Ir a SGIVPOS</a></p>
                    
                    <h3>¿Qué puedes hacer?</h3>
                    <ul class='features'>
                        <li>Explorar nuestro catálogo de mangueras y conexiones hidráulicas</li>
                        <li>Agregar productos a tu carrito</li>
                        <li>Realizar compras en línea</li>
                        <li>Ver tu historial de compras</li>
                        <li>Descargar tus tickets digitales</li>
                    </ul>
                    
                    <p>Si tienes alguna pregunta, contáctanos en <strong>info@elpuente.com</strong></p>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 SGIVPOS - MyC El Puente | Mangueras y Conexiones Hidráulicas</p>
                </div>
            </div>
        </body>
    </html>
    ";
}

/**
 * Template de correo - Credenciales de empleado
 */
function plantillaCredencialesEmpleado($nombre, $email, $password, $rol) {
    return "
    <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #3498db; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                .credentials { background-color: #ecf0f1; padding: 15px; border-left: 4px solid #3498db; margin: 20px 0; }
                .credentials p { margin: 8px 0; }
                .footer { background-color: #ecf0f1; padding: 10px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Bienvenido al Equipo SGIVPOS</h1>
                </div>
                <div class='content'>
                    <p>Hola <strong>$nombre</strong>,</p>
                    <p>Tu cuenta como <strong>" . ucfirst($rol) . "</strong> ha sido creada en el sistema SGIVPOS.</p>
                    
                    <div class='credentials'>
                        <p><strong>URL de Acceso:</strong> <a href='" . ($_ENV['APP_URL'] ?? 'http://localhost:8081') . "/public/login.php'>" . ($_ENV['APP_URL'] ?? 'http://localhost:8081') . "/public/login.php</a></p>
                        <p><strong>Usuario (Email):</strong> $email</p>
                        <p><strong>Contraseña Temporal:</strong> $password</p>
                        <p><strong>Rol:</strong> " . ucfirst($rol) . "</p>
                    </div>
                    
                    <p><strong>⚠️ Importante:</strong></p>
                    <ul>
                        <li>Guarda estas credenciales en un lugar seguro</li>
                        <li>Te recomendamos cambiar tu contraseña al primer acceso</li>
                        <li>No compartas tu contraseña con nadie</li>
                    </ul>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 SGIVPOS - MyC El Puente | Mangueras y Conexiones Hidráulicas</p>
                </div>
            </div>
        </body>
    </html>
    ";
}

/**
 * Template de correo - Alerta de stock bajo
 */
function plantillaAlertaStock($nombreProducto, $stockActual, $stockMinimo) {
    return "
    <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #e67e22; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                .alert { background-color: #fff3cd; border-left: 4px solid #e67e22; padding: 15px; margin: 20px 0; }
                .footer { background-color: #ecf0f1; padding: 10px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>⚠️ Alerta de Stock Bajo</h1>
                </div>
                <div class='content'>
                    <p>Hola Administrador,</p>
                    <p>Te informamos que uno de tus productos ha alcanzado un nivel de stock bajo:</p>
                    
                    <div class='alert'>
                        <p><strong>Producto:</strong> $nombreProducto</p>
                        <p><strong>Stock Actual:</strong> $stockActual unidades</p>
                        <p><strong>Stock Mínimo Configurado:</strong> $stockMinimo unidades</p>
                    </div>
                    
                    <p>Te recomendamos revisar tu inventario y realizar una reorden si es necesario.</p>
                    <p><a href='" . ($_ENV['APP_URL'] ?? 'http://localhost:8081') . "/public/admin/producto/productos.php'>Ver productos en el sistema</a></p>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 SGIVPOS - MyC El Puente | Mangueras y Conexiones Hidráulicas</p>
                </div>
            </div>
        </body>
    </html>
    ";
}

/**
 * Template de correo - Ticket de compra
 */
function plantillaTicketCompra($numeroVenta, $fecha, $items, $total, $nombre) {
    $itemsHTML = '';
    foreach ($items as $item) {
        $itemsHTML .= "
        <tr>
            <td>{$item['nombre']}</td>
            <td align='right'>{$item['cantidad']}</td>
            <td align='right'>$" . number_format($item['precio'], 2) . "</td>
            <td align='right'>$" . number_format($item['subtotal'], 2) . "</td>
        </tr>";
    }
    
    return "
    <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #27ae60; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                .content { padding: 30px; border: 1px solid #ddd; }
                .invoice { margin: 20px 0; }
                .invoice-header { background-color: #ecf0f1; padding: 10px; font-weight: bold; }
                table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                table td { padding: 10px; border-bottom: 1px solid #ddd; }
                .total { background-color: #ecf0f1; font-weight: bold; font-size: 18px; }
                .footer { background-color: #ecf0f1; padding: 10px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ Compra Completada</h1>
                </div>
                <div class='content'>
                    <p>Hola <strong>$nombre</strong>,</p>
                    <p>Tu compra ha sido registrada exitosamente. Aquí está el resumen:</p>
                    
                    <div class='invoice'>
                        <div class='invoice-header'>Número de Venta: #$numeroVenta</div>
                        <p><strong>Fecha:</strong> $fecha</p>
                        
                        <table>
                            <tr class='invoice-header'>
                                <td>Producto</td>
                                <td align='right'>Cantidad</td>
                                <td align='right'>Precio</td>
                                <td align='right'>Subtotal</td>
                            </tr>
                            $itemsHTML
                            <tr class='total'>
                                <td colspan='3' align='right'>Total:</td>
                                <td align='right'>\\$$total</td>
                            </tr>
                        </table>
                    </div>
                    
                    <p>Puedes ver tu historial de compras accediendo a tu cuenta en el sitio.</p>
                    <p>Gracias por tu compra en <strong>SGIVPOS</strong>.</p>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 SGIVPOS - MyC El Puente | Mangueras y Conexiones Hidráulicas</p>
                </div>
            </div>
        </body>
    </html>
    ";
}

?>
