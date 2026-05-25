<?php
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../includes/email_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}

$nombre           = sanitize($_POST['nombre'] ?? '');
$email            = sanitize($_POST['email'] ?? '');
$password         = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

if (empty($nombre) || empty($email) || empty($password)) {
    redirect('register.php?error=empty');
}

if ($password !== $password_confirm) {
    redirect('register.php?error=passwords_not_match');
}

try {
    $pdo = getDBConnection();

    // Verificar si el email ya existe
    $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        redirect('register.php?error=email_exists');
    }

    // Hash de la contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insertar usuario (rol 4 = cliente)
    $stmt = $pdo->prepare("
        INSERT INTO usuarios (nombre, email, password_hash, id_rol, activo)
        VALUES (?, ?, ?, 4, TRUE)
    ");
    $stmt->execute([$nombre, $email, $password_hash]);

    // ===========================================================
    // CORREO DE BIENVENIDA (Sprint 6 - PHPMailer)
    // ===========================================================
    try {
        $contenido = '
            <h2 style="color:#2c3e50;margin-top:0;font-size:22px;">&iexcl;Bienvenido a SGIVPOS, ' . htmlspecialchars($nombre) . '! &#127881;</h2>
            <p>Tu cuenta fue creada exitosamente en <strong>MyC El Puente</strong>, tu tienda especializada en mangueras y conexiones hidr&aacute;ulicas.</p>

            <div style="background:#f8f9fa;border-left:4px solid #FF6B35;padding:20px;margin:25px 0;border-radius:6px;">
                <h3 style="margin:0 0 12px;color:#2c3e50;font-size:17px;">&#128203; Datos de tu cuenta</h3>
                <p style="margin:8px 0;"><strong>Nombre:</strong> ' . htmlspecialchars($nombre) . '</p>
                <p style="margin:8px 0;"><strong>Correo:</strong> ' . htmlspecialchars($email) . '</p>
                <p style="margin:8px 0 0;color:#7f8c8d;font-size:13px;">
                    Por seguridad, no enviamos tu contraseña por correo. Usa la que registraste para iniciar sesión.
                </p>
            </div>

            <h3 style="color:#2c3e50;font-size:17px;">&iquest;Qu&eacute; puedes hacer ahora?</h3>
            <ul style="line-height:1.9;padding-left:20px;">
                <li>&#128722; Explorar el catálogo de mangueras SAE, conexiones JIC, ORB, NPT y más</li>
                <li>&#128179; Realizar compras con múltiples métodos de pago</li>
                <li>&#128230; Consultar el historial de tus pedidos</li>
                <li>&#11088; Acceder a precios preferenciales</li>
            </ul>

            <div style="text-align:center;margin:30px 0;">
                <a href="https://localhost:8000/public/login.php"
                   style="background:linear-gradient(135deg,#FF6B35 0%,#D32F2F 100%);color:#ffffff;padding:14px 38px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">
                    Iniciar sesión
                </a>
            </div>

            <p style="color:#7f8c8d;font-size:13px;text-align:center;margin-top:30px;">
                &iquest;Necesitas ayuda? Contáctanos respondiendo a este correo.
            </p>
        ';

        // Usar la función enviarCorreo directamente
        enviarCorreo(
            $email,
            '🎉 Bienvenido a SGIVPOS - MyC El Puente',
            $contenido
        );
    } catch (Exception $e) {
        // No detenemos el flujo si falla el correo
        error_log('[register] correo bienvenida fallo: ' . $e->getMessage());
    }

    // Redirigir al login con mensaje de éxito
    redirect('login.php?success=registered');

} catch (PDOException $e) {
    error_log("Error en registro: " . $e->getMessage());
    redirect('register.php?error=system');
}
