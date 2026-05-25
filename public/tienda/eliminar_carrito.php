<?php
require_once '../../config/database.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../login.php');
}

$id_carrito = intval($_GET['id'] ?? 0);

if ($id_carrito <= 0) {
    redirect('carrito.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Eliminar solo si pertenece al usuario
    $stmt = $pdo->prepare("DELETE FROM carrito WHERE id_carrito = ? AND id_usuario = ?");
    $stmt->execute([$id_carrito, $_SESSION['user_id']]);
    
    redirect('carrito.php?success=removed');
    
} catch (PDOException $e) {
    error_log("Error al eliminar del carrito: " . $e->getMessage());
    redirect('carrito.php?error=system');
}
?>
