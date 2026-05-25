<?php
require_once '../../config/database.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id_producto = intval($_POST['id_producto'] ?? 0);
$cantidad = intval($_POST['cantidad'] ?? 1);

if ($id_producto <= 0 || $cantidad <= 0) {
    redirect('index.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Verificar que el producto existe y tiene stock
    $stmt = $pdo->prepare("SELECT stock_actual FROM productos WHERE id_producto = ? AND activo = TRUE");
    $stmt->execute([$id_producto]);
    $producto = $stmt->fetch();
    
    if (!$producto) {
        redirect('index.php?error=not_found');
    }
    
    if ($producto['stock_actual'] < $cantidad) {
        redirect('index.php?error=no_stock');
    }
    
    // Verificar si ya está en el carrito
    $stmt = $pdo->prepare("SELECT id_carrito, cantidad FROM carrito WHERE id_usuario = ? AND id_producto = ?");
    $stmt->execute([$_SESSION['user_id'], $id_producto]);
    $carrito_item = $stmt->fetch();
    
    if ($carrito_item) {
        // Actualizar cantidad
        $nueva_cantidad = $carrito_item['cantidad'] + $cantidad;
        if ($nueva_cantidad > $producto['stock_actual']) {
            redirect('index.php?error=exceed_stock');
        }
        
        $stmt = $pdo->prepare("UPDATE carrito SET cantidad = ? WHERE id_carrito = ?");
        $stmt->execute([$nueva_cantidad, $carrito_item['id_carrito']]);
    } else {
        // Insertar nuevo
        $stmt = $pdo->prepare("INSERT INTO carrito (id_usuario, id_producto, cantidad) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $id_producto, $cantidad]);
    }
    
    redirect('carrito.php?success=added');
    
} catch (PDOException $e) {
    error_log("Error al agregar al carrito: " . $e->getMessage());
    redirect('index.php?error=system');
}
?>
