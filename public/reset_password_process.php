<?php
require_once __DIR__ . '/../app/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$token    = $_POST['token']            ?? '';
$password = $_POST['password']         ?? '';
$confirm  = $_POST['password_confirm'] ?? '';

if (strlen($password) < 6) {
    redirect('reset_password.php?token=' . urlencode($token) . '&error=short');
}

if ($password !== $confirm) {
    redirect('reset_password.php?token=' . urlencode($token) . '&error=mismatch');
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    // Validar token nuevamente (puede haber expirado entre navegación y submit)
    $stmt = $pdo->prepare("
        SELECT * FROM password_resets
        WHERE token = ? AND used = 0 AND expires_at > NOW()
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $reset = $stmt->fetch();

    if (!$reset) {
        throw new Exception('Token inválido o expirado');
    }

    // Hashear nueva contraseña
    $hash = password_hash($password, PASSWORD_DEFAULT);

    // Actualizar usuario
    $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE email = ?")
        ->execute([$hash, $reset['email']]);

    // Marcar token como usado
    $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")
        ->execute([$reset['id']]);

    $pdo->commit();

    redirect('login.php?success=password_reset');

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error reset_password_process: ' . $e->getMessage());
    redirect('reset_password.php?token=' . urlencode($token) . '&error=system');
}
