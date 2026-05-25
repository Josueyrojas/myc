<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - SGIVPOS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-box">
            <!-- Header -->
            <div class="login-header">
                <div class="login-logo">
                    <i class="bi bi-shop"></i>
                </div>
                <h1>SGIVPOS</h1>
                <p>Mangueras y Conexiones Hidráulicas</p>
            </div>

            <!-- Mensaje de error -->
            <?php if (isset($_GET['error'])): ?>
                <div class="error-message">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                    <?php
                    $error = $_GET['error'];
                    if ($error === 'invalid') echo 'Credenciales inválidas. Verifica tu email y contraseña.';
                    elseif ($error === 'inactive') echo 'Tu cuenta está inactiva. Contacta al administrador.';
                    elseif ($error === 'login_required') echo 'Debes iniciar sesión para continuar.';
                    else echo 'Error al iniciar sesión. Intenta nuevamente.';
                    ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success']) && $_GET['success'] === 'registered'): ?>
                <div class="error-message success">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>¡Registro exitoso! Ya puedes iniciar sesión.</span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success']) && $_GET['success'] === 'password_reset'): ?>
                <div class="error-message success">
                    <i class="bi bi-shield-check"></i>
                    <span>Contraseña restablecida correctamente. Ya puedes iniciar sesión.</span>
                </div>
            <?php endif; ?>

            <!-- Formulario -->
            <form id="loginForm" action="login_process.php" method="POST">
                <?php if (isset($_GET['redirect']) && isset($_GET['product'])): ?>
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_GET['redirect']); ?>">
                    <input type="hidden" name="product" value="<?php echo htmlspecialchars($_GET['product']); ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="email">
                        <i class="bi bi-envelope-fill"></i>
                        Correo Electrónico
                    </label>
                    <input type="email" id="email" name="email" placeholder="usuario@ejemplo.com" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="bi bi-lock-fill"></i>
                        Contraseña
                    </label>
                    <div class="password-input">
                        <input type="password" id="password" name="password" placeholder="••••••••" required>
                        <button type="button" class="toggle-password" onclick="togglePassword()">
                            <i class="bi bi-eye-fill" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Iniciar Sesión
                </button>

                <div style="text-align:center;margin-top:15px;">
                    <a href="forgot_password.php" style="color:#FF6B35;text-decoration:none;font-size:14px;">
                        <i class="bi bi-question-circle"></i> ¿Olvidaste tu contraseña?
                    </a>
                </div>
            </form>

            <!-- Footer -->
            <div class="login-footer">
                <div class="register-link">
                    ¿No tienes cuenta? <a href="register.php">Regístrate aquí</a>
                </div>
                <div class="back-to-store">
                    <a href="/" class="btn-back-store">
                        <i class="bi bi-arrow-left-circle"></i> Regresar a la tienda
                    </a>
                </div>

                <div class="help-text">Usuarios de demostración:</div>
                <div class="demo-users">
                    <button type="button" class="demo-btn" onclick="fillLogin('admin@pos.com', 'password')">
                        <i class="bi bi-person-gear"></i>
                        <span>Administrador</span>
                    </button>
                    <button type="button" class="demo-btn" onclick="fillLogin('cliente@pos.com', 'password')">
                        <i class="bi bi-person"></i>
                        <span>Cliente</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Info del sistema -->
        <div style="text-align: center; margin-top: 20px; color: white; font-size: 13px; opacity: 0.9;">
            <p><i class="bi bi-shield-check"></i> Sistema seguro y encriptado</p>
        </div>
    </div>

    <script>
        // Toggle mostrar/ocultar contraseña
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye-fill');
                toggleIcon.classList.add('bi-eye-slash-fill');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash-fill');
                toggleIcon.classList.add('bi-eye-fill');
            }
        }

        // Llenar login con usuarios demo
        function fillLogin(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
            document.getElementById('email').focus();
        }

        // Agregar loading state al enviar
        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = this.querySelector('.btn-login');
            btn.classList.add('loading');
        });
    </script>
</body>
</html>