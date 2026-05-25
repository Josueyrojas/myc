<?php
require_once '../../config/database.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('carrito.php');
}

$id_carrito = intval($_POST['id_carrito'] ?? 0);
$cantidad = intval($_POST['cantidad'] ?? 0);

if ($id_carrito <= 0 || $cantidad <= 0) {
    redirect('carrito.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Verificar que el item pertenece al usuario
    $stmt = $pdo->prepare("
        SELECT c.*, p.stock_actual 
        FROM carrito c
        JOIN productos p ON c.id_producto = p.id_producto
        WHERE c.id_carrito = ? AND c.id_usuario = ?
    ");
    $stmt->execute([$id_carrito, $_SESSION['user_id']]);
    $item = $stmt->fetch();
    
    if (!$item) {
        redirect('carrito.php?error=not_found');
    }
    
    if ($cantidad > $item['stock_actual']) {
        redirect('carrito.php?error=exceed_stock');
    }
    
    // Actualizar cantidad
    $stmt = $pdo->prepare("UPDATE carrito SET cantidad = ? WHERE id_carrito = ?");
    $stmt->execute([$cantidad, $id_carrito]);
    
    redirect('carrito.php?success=updated');
    
} catch (PDOException $e) {
    error_log("Error al actualizar carrito: " . $e->getMessage());
    redirect('carrito.php?error=system');
}
?>
