<?php
require_once __DIR__ . '/../app/config/database.php';

$token  = $_GET['token'] ?? '';
$valido = false;

if (!empty($token)) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM password_resets
            WHERE token = ? AND used = 0 AND expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $reset  = $stmt->fetch();
        $valido = (bool)$reset;
    } catch (PDOException $e) {
        error_log('Error validando token: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Contraseña - SGIVPOS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-box">
            <!-- Header -->
            <div class="login-header">
                <div class="login-logo">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h1>Nueva Contraseña</h1>
                <p>Crea una contraseña segura para tu cuenta</p>
            </div>

            <?php if (!$valido): ?>
                <div class="error-message">
                    <i class="bi bi-x-circle-fill"></i>
                    <span>El enlace no es válido o ya expiró. Por favor solicita uno nuevo.</span>
                </div>
                <a href="forgot_password.php" class="btn-login" style="text-decoration:none;display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-arrow-clockwise"></i>
                    Solicitar nuevo enlace
                </a>
            <?php else: ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="error-message">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>
                        <?php
                        $err = $_GET['error'];
                        if ($err === 'mismatch') echo 'Las contraseñas no coinciden.';
                        elseif ($err === 'short') echo 'La contraseña debe tener al menos 6 caracteres.';
                        else echo 'Error procesando la solicitud. Inténtalo de nuevo.';
                        ?>
                        </span>
                    </div>
                <?php endif; ?>

                <form action="reset_password_process.php" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <div class="form-group">
                        <label for="password">
                            <i class="bi bi-key-fill"></i>
                            Nueva contraseña
                        </label>
                        <div class="password-input">
                            <input type="password" id="password" name="password"
                                   placeholder="Mínimo 6 caracteres" required minlength="6" autofocus>
                            <button type="button" class="toggle-password" onclick="togglePassword('password','toggleIcon1')">
                                <i class="bi bi-eye-fill" id="toggleIcon1"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">
                            <i class="bi bi-key-fill"></i>
                            Confirmar contraseña
                        </label>
                        <div class="password-input">
                            <input type="password" id="password_confirm" name="password_confirm"
                                   placeholder="Repite la contraseña" required minlength="6">
                            <button type="button" class="toggle-password" onclick="togglePassword('password_confirm','toggleIcon2')">
                                <i class="bi bi-eye-fill" id="toggleIcon2"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="bi bi-check-circle-fill"></i>
                        Restablecer contraseña
                    </button>
                </form>
            <?php endif; ?>

            <div class="login-footer">
                <div class="register-link">
                    <a href="login.php"><i class="bi bi-arrow-left-circle"></i> Volver al inicio de sesión</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon  = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye-fill');
                icon.classList.add('bi-eye-slash-fill');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash-fill');
                icon.classList.add('bi-eye-fill');
            }
        }
    </script>
</body>
</html>
