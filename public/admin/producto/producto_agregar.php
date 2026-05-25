<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('productos.php');
}

$codigo_barras = sanitize($_POST['codigo_barras'] ?? '');
$nombre = sanitize($_POST['nombre'] ?? '');
$descripcion = sanitize($_POST['descripcion'] ?? '');
$precio_compra = floatval($_POST['precio_compra'] ?? 0);
$precio_venta = floatval($_POST['precio_venta'] ?? 0);
$stock_actual = intval($_POST['stock_actual'] ?? 0);
$stock_minimo = intval($_POST['stock_minimo'] ?? 5);
$id_categoria = intval($_POST['id_categoria'] ?? 0);
$id_proveedor = !empty($_POST['id_proveedor']) ? intval($_POST['id_proveedor']) : null;

if (empty($nombre) || $precio_compra <= 0 || $precio_venta <= 0) {
    redirect('productos.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO productos (
            codigo_barras, nombre, descripcion, precio_compra, precio_venta,
            stock_actual, stock_minimo, id_categoria, id_proveedor, activo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, TRUE)
    ");
    
    $stmt->execute([
        $codigo_barras ?: null,
        $nombre,
        $descripcion ?: null,
        $precio_compra,
        $precio_venta,
        $stock_actual,
        $stock_minimo,
        $id_categoria,
        $id_proveedor
    ]);
    
    redirect('productos.php?success=added');
    
} catch (PDOException $e) {
    error_log("Error al agregar producto: " . $e->getMessage());
    redirect('productos.php?error=system');
}
?>
