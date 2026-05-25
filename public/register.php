<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - SGIVPOS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-box">
            <!-- Header -->
            <div class="login-header">
                <div class="login-logo">
                    <i class="bi bi-person-plus-fill"></i>
                </div>
                <h1>Crear Cuenta</h1>
                <p>Regístrate para empezar a comprar</p>
            </div>

            <!-- Mensajes -->
            <?php if (isset($_GET['error'])): ?>
                <div class="error-message">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                    <?php
                    $error = $_GET['error'];
                    if ($error === 'email_exists') echo 'Este email ya está registrado.';
                    elseif ($error === 'passwords_not_match') echo 'Las contraseñas no coinciden.';
                    elseif ($error === 'empty') echo 'Todos los campos son obligatorios.';
                    else echo 'Error al registrarse. Intenta nuevamente.';
                    ?>
                    </span>
                </div>
            <?php endif; ?>

            <!-- Formulario -->
            <form id="registerForm" action="register_process.php" method="POST">
                <div class="form-group">
                    <label for="nombre">
                        <i class="bi bi-person-fill"></i>
                        Nombre Completo
                    </label>
                    <input type="text" id="nombre" name="nombre" placeholder="Juan Pérez" required autofocus>
                </div>

                <div class="form-group">
                    <label for="email">
                        <i class="bi bi-envelope-fill"></i>
                        Correo Electrónico
                    </label>
                    <input type="email" id="email" name="email" placeholder="tu@email.com" required>
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="bi bi-lock-fill"></i>
                        Contraseña
                    </label>
                    <div class="password-input">
                        <input type="password" id="password" name="password" placeholder="••••••••" required minlength="6">
                        <button type="button" class="toggle-password" onclick="togglePassword('password', 'toggleIcon1')">
                            <i class="bi bi-eye-fill" id="toggleIcon1"></i>
                        </button>
                    </div>
                    <small style="color: #7f8c8d; font-size: 12px; display: block; margin-top: 5px;">
                        Mínimo 6 caracteres
                    </small>
                </div>

                <div class="form-group">
                    <label for="password_confirm">
                        <i class="bi bi-lock-fill"></i>
                        Confirmar Contraseña
                    </label>
                    <div class="password-input">
                        <input type="password" id="password_confirm" name="password_confirm" placeholder="••••••••" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password_confirm', 'toggleIcon2')">
                            <i class="bi bi-eye-fill" id="toggleIcon2"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-person-check-fill"></i>
                    Crear Cuenta
                </button>
            </form>

            <!-- Footer -->
            <div class="login-footer">
                <div class="register-link">
                    ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-top: 20px; color: white; font-size: 13px; opacity: 0.9;">
            <p><i class="bi bi-shield-check"></i> Tus datos están protegidos</p>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(iconId);
            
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

        document.getElementById('registerForm').addEventListener('submit', function() {
            const btn = this.querySelector('.btn-login');
            btn.classList.add('loading');
        });
    </script>
</body>
</html>