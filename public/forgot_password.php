<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - SGIVPOS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-box">
            <!-- Header -->
            <div class="login-header">
                <div class="login-logo">
                    <i class="bi bi-key-fill"></i>
                </div>
                <h1>Recuperar Contraseña</h1>
                <p>Te enviaremos un enlace para restablecerla</p>
            </div>

            <!-- Mensaje de éxito -->
            <?php if (isset($_GET['ok'])): ?>
                <div class="error-message success">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Si el correo existe en nuestro sistema, recibirás un enlace de recuperación en unos minutos. Revisa también tu carpeta de spam.</span>
                </div>
            <?php endif; ?>

            <!-- Mensaje de error -->
            <?php if (isset($_GET['error'])): ?>
                <div class="error-message">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                    <?php
                    $err = $_GET['error'];
                    if ($err === 'invalid_email') echo 'Por favor ingresa un correo válido.';
                    else echo 'Hubo un problema. Inténtalo de nuevo.';
                    ?>
                    </span>
                </div>
            <?php endif; ?>

            <!-- Formulario -->
            <form action="forgot_password_process.php" method="POST">
                <div class="form-group">
                    <label for="email">
                        <i class="bi bi-envelope-fill"></i>
                        Correo Electrónico
                    </label>
                    <input type="email" id="email" name="email" placeholder="usuario@ejemplo.com" required autofocus>
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-send-fill"></i>
                    Enviar enlace de recuperación
                </button>
            </form>

            <!-- Footer -->
            <div class="login-footer">
                <div class="register-link">
                    <a href="login.php"><i class="bi bi-arrow-left-circle"></i> Volver a iniciar sesión</a>
                </div>
            </div>
        </div>

        <!-- Info del sistema -->
        <div style="text-align: center; margin-top: 20px; color: white; font-size: 13px; opacity: 0.9;">
            <p><i class="bi bi-shield-check"></i> Token con expiración de 1 hora</p>
        </div>
    </div>
</body>
</html>
