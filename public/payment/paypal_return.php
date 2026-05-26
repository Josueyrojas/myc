<?php
/**
 * PayPal Payment Return Handler
 * Procesa la respuesta de PayPal después de que el usuario autoriza el pago
 */

require_once '../../config/database.php';
require_once '../../includes/email_helper.php';

session_start();

if (!isLoggedIn() || !isCliente()) {
    redirect('../index.php');
}

$pdo = getDBConnection();

try {
    // Obtener parámetros
    $token = $_GET['token'] ?? null;
    $orderId = $_SESSION['paypal_order_id'] ?? null;
    
    if (!$token || !$orderId) {
        throw new Exception("Parámetros inválidos");
    }
    
    // Validar que el pedido existe y pertenece al usuario actual
    $stmt = $pdo->prepare("SELECT * FROM ordenes_paypal WHERE id_orden = ? AND id_usuario = ?");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $orden = $stmt->fetch();
    
    if (!$orden) {
        throw new Exception("Orden no encontrada");
    }
    
    // En un sistema real, aquí validaríamos con la API de PayPal
    // Para el simulador, asumimos que es exitoso el 95% del tiempo
    $esExitoso = rand(1, 100) <= 95;
    
    if (!$esExitoso) {
        // Pago rechazado
        $pdo->prepare("UPDATE ordenes_paypal SET estado = 'rechazado' WHERE id_orden = ?")
            ->execute([$orderId]);
        
        header('Location: ../tienda/checkout.php?error=paypal_rejected');
        exit;
    }
    
    // Obtener detalles de la orden
    $stmt = $pdo->prepare("
        SELECT o.*, 
               GROUP_CONCAT(CONCAT(p.nombre, ' x', oi.cantidad) SEPARATOR ', ') as productos,
               GROUP_CONCAT(oi.subtotal SEPARATOR ',') as subtotales
        FROM ordenes_paypal o
        LEFT JOIN orden_items_paypal oi ON o.id_orden = oi.id_orden
        LEFT JOIN productos p ON oi.id_producto = p.id_producto
        WHERE o.id_orden = ?
        GROUP BY o.id_orden
    ");
    $stmt->execute([$orderId]);
    $detallePago = $stmt->fetch();
    
    // Obtener items de la orden para actualizar stock
    $stmt = $pdo->prepare("
        SELECT oi.*, p.stock_actual
        FROM orden_items_paypal oi
        JOIN productos p ON oi.id_producto = p.id_producto
        WHERE oi.id_orden = ?
    ");
    $stmt->execute([$orderId]);
    $itemsOrden = $stmt->fetchAll();
    
    // Iniciar transacción
    $pdo->beginTransaction();
    
    // Actualizar estado de la orden
    $stmt = $pdo->prepare("
        UPDATE ordenes_paypal 
        SET estado = 'pagada', 
            id_transaccion = ?,
            fecha_pago = NOW()
        WHERE id_orden = ?
    ");
    $stmt->execute([
        'PP-SIM-' . date('YmdHis') . '-' . rand(10000, 99999),
        $orderId
    ]);
    
    // Actualizar stock de productos
    foreach ($itemsOrden as $item) {
        $stmt = $pdo->prepare("
            UPDATE productos
            SET stock_actual = stock_actual - ?
            WHERE id_producto = ?
        ");
        $stmt->execute([$item['cantidad'], $item['id_producto']]);
        
        // Registrar movimiento de inventario
        $stmt = $pdo->prepare("
            INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, id_usuario, observaciones)
            VALUES (?, 'salida', ?, ?, ?)
        ");
        $stmt->execute([
            $item['id_producto'],
            $item['cantidad'],
            $_SESSION['user_id'],
            'Venta PayPal - Orden: ' . $orderId
        ]);
    }
    
    $pdo->commit();
    
    // Enviar correo de confirmación de pago
    try {
        $clienteEmail = $_SESSION['user_email'] ?? '';
        $clienteNombre = $_SESSION['user_name'] ?? 'Cliente';
        
        if (filter_var($clienteEmail, FILTER_VALIDATE_EMAIL)) {
            $contenido = '
                <h2 style="color:#27ae60;margin-top:0;font-size:24px;">✅ ¡Pago Recibido!</h2>
                <p>Hola <strong>' . htmlspecialchars($clienteNombre) . '</strong>, tu pago ha sido procesado exitosamente.</p>
                
                <div style="background:#f8f9fa;padding:20px;margin:25px 0;border-radius:8px;">
                    <p style="margin:8px 0;"><strong>📋 Número de Orden:</strong> ' . htmlspecialchars($orderId) . '</p>
                    <p style="margin:8px 0;"><strong>💳 Método de Pago:</strong> PayPal</p>
                    <p style="margin:8px 0;"><strong>💰 Monto:</strong> $' . number_format($detallePago['monto_total'] ?? 0, 2) . '</p>
                    <p style="margin:8px 0;"><strong>📅 Fecha:</strong> ' . date('d/m/Y H:i') . '</p>
                </div>
                
                <h3 style="color:#2c3e50;margin-top:25px;">📦 Detalles de tu Compra</h3>
                <p>' . htmlspecialchars($detallePago['productos'] ?? 'Productos') . '</p>
                
                <div style="background:#e8f5e9;border-left:4px solid #27ae60;padding:15px;margin:20px 0;border-radius:6px;">
                    <p style="margin:0;"><strong>Próximos Pasos:</strong> Nos pondremos en contacto contigo para coordinar la entrega de tu pedido.</p>
                </div>
                
                <p style="color:#7f8c8d;font-size:13px;margin-top:20px;">
                    ¿Preguntas? Contáctanos en <strong>info@elpuente.com</strong>
                </p>
            ';
            
            enviarCorreo(
                $clienteEmail,
                '✅ Pago Confirmado - Orden #' . $orderId,
                $contenido
            );
        }
    } catch (Exception $e) {
        error_log('Error enviando correo de confirmación PayPal: ' . $e->getMessage());
    }
    
    // Redirigir a página de éxito
    header('Location: ../tienda/checkout_success.php?order_id=' . urlencode($orderId));
    exit;
    
} catch (Exception $e) {
    error_log('Error en paypal_return: ' . $e->getMessage());
    header('Location: ../tienda/checkout.php?error=paypal_error&msg=' . urlencode($e->getMessage()));
    exit;
}
?>
