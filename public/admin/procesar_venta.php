<?php
require_once '../../config/database.php';
require_once '../../includes/stock_alert.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('ventas.php');
}

$items_json = $_POST['items'] ?? '';
$total = floatval($_POST['total'] ?? 0);
$metodo_pago = sanitize($_POST['metodo_pago'] ?? '');

if (empty($items_json) || $total <= 0 || !in_array($metodo_pago, ['efectivo', 'tarjeta', 'transferencia'])) {
    redirect('ventas.php?error=invalid');
}

$items = json_decode($items_json, true);
if (!$items || !is_array($items) || empty($items)) {
    redirect('ventas.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();
    
    // Generar folio único
    $folio = 'POS-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Crear venta
    $stmt = $pdo->prepare("
        INSERT INTO ventas (folio, total, id_usuario, metodo_pago, estado)
        VALUES (?, ?, ?, ?, 'completada')
    ");
    $stmt->execute([$folio, $total, $_SESSION['user_id'], $metodo_pago]);
    $id_venta = $pdo->lastInsertId();
    
    // Insertar detalles y actualizar stock
    $productos_afectados = [];
    foreach ($items as $item) {
        // Verificar stock disponible
        $stmt = $pdo->prepare("SELECT stock_actual FROM productos WHERE id_producto = ?");
        $stmt->execute([$item['id']]);
        $producto = $stmt->fetch();
        
        if (!$producto || $producto['stock_actual'] < $item['cantidad']) {
            throw new Exception("Stock insuficiente para " . $item['nombre']);
        }
        
        // Insertar detalle de venta
        $subtotal = $item['precio'] * $item['cantidad'];
        $stmt = $pdo->prepare("
            INSERT INTO detalles_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $id_venta,
            $item['id'],
            $item['cantidad'],
            $item['precio'],
            $subtotal
        ]);
        
        // Actualizar stock
        $stmt = $pdo->prepare("
            UPDATE productos 
            SET stock_actual = stock_actual - ? 
            WHERE id_producto = ?
        ");
        $stmt->execute([$item['cantidad'], $item['id']]);
        
        // Registrar movimiento de inventario
        $stmt = $pdo->prepare("
            INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, id_usuario, observaciones)
            VALUES (?, 'salida', ?, ?, ?)
        ");
        $stmt->execute([
            $item['id'],
            $item['cantidad'],
            $_SESSION['user_id'],
            'Venta POS - Folio: ' . $folio
        ]);

        $productos_afectados[] = $item['id'];
    }

    $pdo->commit();

    // ===========================================================
    // ALERTA DE STOCK BAJO A ADMINS (Sprint 6 - PHPMailer)
    // ===========================================================
    foreach ($productos_afectados as $pid) {
        verificarStockBajo($pdo, $pid);
    }

    redirect('ventas.php?success=venta&folio=' . urlencode($folio));
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Error en venta POS: " . $e->getMessage());
    redirect('ventas.php?error=stock');
}
?>
