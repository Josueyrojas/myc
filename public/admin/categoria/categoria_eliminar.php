<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

$id_categoria = intval($_GET['id'] ?? 0);

if ($id_categoria <= 0) {
    redirect('categorias.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Verificar si tiene productos
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM productos WHERE id_categoria = ?");
    $stmt->execute([$id_categoria]);
    $result = $stmt->fetch();
    
    if ($result['total'] > 0) {
        redirect('categorias.php?error=has_products');
    }
    
    // Eliminar categoría
    $stmt = $pdo->prepare("DELETE FROM categorias WHERE id_categoria = ?");
    $stmt->execute([$id_categoria]);
    
    redirect('categorias.php?success=deleted');
    
} catch (PDOException $e) {
    error_log("Error al eliminar categoría: " . $e->getMessage());
    redirect('categorias.php?error=system');
}
?>