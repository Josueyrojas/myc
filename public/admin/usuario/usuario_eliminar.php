<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$id_usuario = intval($_GET['id'] ?? 0);

if ($id_usuario <= 0 || $id_usuario == $_SESSION['user_id']) {
    redirect('usuarios.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Eliminar usuario completamente
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$id_usuario]);
    
    redirect('usuarios.php?success=deleted');
    
} catch (PDOException $e) {
    error_log("Error al eliminar usuario: " . $e->getMessage());
    redirect('usuarios.php?error=system');
}
?>