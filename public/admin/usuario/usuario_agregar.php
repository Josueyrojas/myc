<?php
require_once '../../../config/database.php';
require_once '../../includes/email_helper.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('usuarios.php');
}

$nombre   = sanitize($_POST['nombre'] ?? '');
$email    = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$id_rol   = intval($_POST['id_rol'] ?? 0);

if (empty($nombre) || empty($email) || empty($password) || $id_rol <= 0) {
    redirect('usuarios.php?error=invalid');
}

try {
    $pdo = getDBConnection();

    // Verificar si el email ya existe
    $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        redirect('usuarios.php?error=email_exists');
    }

    // Hash de la contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insertar usuario
    $stmt = $pdo->prepare("
        INSERT INTO usuarios (nombre, email, password_hash, id_rol, activo)
        VALUES (?, ?, ?, ?, TRUE)
    ");
    $stmt->execute([$nombre, $email, $password_hash, $id_rol]);

    // ===========================================================
    // CORREO DE BIENVENIDA AL EMPLEADO (con credenciales)
    // (Sprint 6 - PHPMailer)
    // ===========================================================
    try {
        // Obtener nombre del rol
        $stmtRol = $pdo->prepare("SELECT nombre_rol FROM roles WHERE id_rol = ?");
        $stmtRol->execute([$id_rol]);
        $rolData = $stmtRol->fetch();
        $rolNombre = $rolData ? ucfirst($rolData['nombre_rol']) : 'Empleado';

        $config   = require '../../config/email.php';
        $loginUrl = rtrim($config['app_url'], '/') . '/public/login.php';

        $contenido = '
            <h2 style="color:#2c3e50;margin-top:0;font-size:22px;">&iexcl;Bienvenido al equipo, ' . htmlspecialchars($nombre) . '! &#128075;</h2>
            <p>Se ha creado tu cuenta en <strong>SGIVPOS</strong>, el sistema de gesti&oacute;n de MyC El Puente.</p>

            <div style="background:#f8f9fa;border-left:4px solid #667eea;padding:22px;margin:25px 0;border-radius:6px;">
                <h3 style="margin:0 0 15px;color:#2c3e50;font-size:17px;">&#128272; Tus credenciales de acceso</h3>
                <p style="margin:8px 0;"><strong>Usuario (correo):</strong> ' . htmlspecialchars($email) . '</p>
                <p style="margin:8px 0;"><strong>Contrase&ntilde;a temporal:</strong>
                    <code style="background:#fff;padding:4px 10px;border-radius:4px;font-family:monospace;border:1px solid #dee2e6;">' . htmlspecialchars($password) . '</code>
                </p>
                <p style="margin:8px 0;"><strong>Rol asignado:</strong> ' . htmlspecialchars($rolNombre) . '</p>
            </div>

            <div style="background:#fff3cd;border-left:4px solid #f39c12;padding:15px 18px;margin:20px 0;border-radius:6px;color:#856404;">
                <strong>&#9888; Importante:</strong> Por seguridad te recomendamos cambiar tu contrase&ntilde;a la primera vez que ingreses, usando la opci&oacute;n &laquo;&iquest;Olvidaste tu contrase&ntilde;a?&raquo; desde la pantalla de inicio de sesi&oacute;n.
            </div>

            <div style="text-align:center;margin:30px 0;">
                <a href="' . $loginUrl . '"
                   style="background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:#ffffff;padding:14px 38px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">
                    Acceder al sistema
                </a>
            </div>

            <p style="color:#7f8c8d;font-size:13px;text-align:center;margin-top:30px;">
                Si recibiste este correo por error, por favor cont&aacute;ctanos.
            </p>
        ';

        $emailHelper = new EmailHelper();
        $emailHelper->enviar(
            $email,
            '👋 Bienvenido al equipo SGIVPOS - Tus credenciales',
            EmailHelper::plantillaBase('Credenciales de acceso', $contenido)
        );
    } catch (Exception $e) {
        error_log('[usuario_agregar] correo bienvenida fallo: ' . $e->getMessage());
    }

    redirect('usuarios.php?success=added');

} catch (PDOException $e) {
    error_log("Error al agregar usuario: " . $e->getMessage());
    redirect('usuarios.php?error=system');
}
