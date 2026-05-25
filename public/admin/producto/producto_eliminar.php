<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../index.php');
}

$id_producto = intval($_GET['id'] ?? 0);

if ($id_producto <= 0) {
    redirect('productos.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Verificar si tiene ventas asociadas
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM detalles_venta WHERE id_producto = ?");
    $stmt->execute([$id_producto]);
    $result = $stmt->fetch();
    
    if ($result['total'] > 0) {
        // No eliminar físicamente, solo desactivar
        $stmt = $pdo->prepare("UPDATE productos SET activo = FALSE WHERE id_producto = ?");
        $stmt->execute([$id_producto]);
    } else {
        // Eliminar físicamente
        $stmt = $pdo->prepare("DELETE FROM productos WHERE id_producto = ?");
        $stmt->execute([$id_producto]);
    }
    
    redirect('productos.php?success=deleted');
    
} catch (PDOException $e) {
    error_log("Error al eliminar producto: " . $e->getMessage());
    redirect('productos.php?error=system');
}
?>
