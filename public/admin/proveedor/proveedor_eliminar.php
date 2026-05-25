<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../index.php');
}

$id_proveedor = intval($_GET['id'] ?? 0);

if ($id_proveedor <= 0) {
    redirect('proveedores.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Verificar si tiene productos asociados
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM productos WHERE id_proveedor = ?");
    $stmt->execute([$id_proveedor]);
    $result = $stmt->fetch();
    
    if ($result['total'] > 0) {
        redirect('proveedores.php?error=has_products');
    }
    
    // Eliminar proveedor
    $stmt = $pdo->prepare("DELETE FROM proveedores WHERE id_proveedor = ?");
    $stmt->execute([$id_proveedor]);
    
    redirect('proveedores.php?success=deleted');
    
} catch (PDOException $e) {
    error_log("Error al eliminar proveedor: " . $e->getMessage());
    redirect('proveedores.php?error=system');
}
?>
