<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../includes/email_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('forgot_password.php');
}

$email = sanitize($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect('forgot_password.php?error=invalid_email');
}

try {
    $pdo = getDBConnection();

    // Verificar si el usuario existe (sin revelar resultado al cliente)
    $stmt = $pdo->prepare("
        SELECT id_usuario, nombre, email
        FROM usuarios
        WHERE email = ? AND activo = TRUE
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    if ($usuario) {
        // Generar token criptográficamente seguro
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Invalidar tokens anteriores no usados de este email
        $pdo->prepare("UPDATE password_resets SET used = 1 WHERE email = ? AND used = 0")
            ->execute([$email]);

        // Guardar nuevo token
        $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)")
            ->execute([$email, $token, $expires]);

        // Construir URL de reseteo
        $resetUrl = 'https://localhost:8000/public/reset_password.php?token=' . $token;

        // Cuerpo HTML del correo
        $contenido = '
            <h2 style="color:#2c3e50;margin-top:0;font-size:22px;">Hola, ' . htmlspecialchars($usuario['nombre']) . ' &#128075;</h2>
            <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta en <strong>SGIVPOS</strong>.</p>
            <p>Haz clic en el siguiente botón para crear una nueva contraseña:</p>

            <div style="text-align:center;margin:30px 0;">
                <a href="' . $resetUrl . '"
                   style="background:linear-gradient(135deg,#FF6B35 0%,#D32F2F 100%);color:#ffffff;padding:15px 38px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;font-size:15px;">
                    Restablecer Contraseña
                </a>
            </div>

            <p style="color:#7f8c8d;font-size:13px;">
                O copia y pega este enlace en tu navegador:<br>
                <a href="' . $resetUrl . '" style="color:#FF6B35;word-break:break-all;">' . $resetUrl . '</a>
            </p>

            <hr style="border:none;border-top:1px solid #ecf0f1;margin:25px 0;">

            <p style="background:#fff3cd;border-left:4px solid #FF6B35;padding:12px 15px;color:#856404;font-size:13px;border-radius:5px;margin:15px 0;">
                <strong>⚠️ Este enlace expira en 1 hora.</strong>
            </p>

            <p style="color:#7f8c8d;font-size:13px;">
                Si tú no solicitaste este cambio, puedes ignorar este correo de forma segura. Tu contraseña actual seguirá siendo válida.
            </p>
        ';

        // Usar enviarCorreo directamente
        enviarCorreo(
            $email,
            '🔐 Restablecer tu contraseña - SGIVPOS',
            $contenido
        );
    }

    // Siempre devolvemos el mismo mensaje (no revelar si el correo existe o no)
    redirect('forgot_password.php?ok=1');

} catch (Exception $e) {
    error_log('Error en forgot_password: ' . $e->getMessage());
    redirect('forgot_password.php?error=system');
}
