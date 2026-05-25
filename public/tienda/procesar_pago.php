<?php
/**
 * Procesar Pago - Integración con PayPal
 * Archivo: public/tienda/procesar_pago.php
 */

require_once '../../config/database.php';
require_once '../../includes/PayPalPaymentHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    json_response(['error' => 'Método no permitido']);
}

// Validar que el usuario esté autenticado
if (!isLoggedIn() || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'cliente') {
    http_response_code(401);
    json_response(['error' => 'No autorizado']);
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

try {
    // Obtener datos del carrito
    $stmt = $pdo->prepare("
        SELECT 
            SUM(c.cantidad * p.precio_venta) as total,
            COUNT(c.id_carrito) as items
        FROM carrito c
        JOIN productos p ON c.id_producto = p.id_producto
        WHERE c.id_usuario = ?
    ");
    $stmt->execute([$user_id]);
    $carrito = $stmt->fetch();
    
    if (!$carrito || $carrito['total'] <= 0) {
        http_response_code(400);
        json_response(['error' => 'Carrito vacío']);
    }
    
    $payment_method = $_POST['payment_method'] ?? 'paypal';
    $total = $carrito['total'];
    
    // Inicializar manejador de PayPal
    $paypal = new PayPalPaymentHandler();
    
    // Crear orden de pago
    $resultado = $paypal->crearOrden([
        'amount' => $total,
        'description' => 'Compra de ' . $carrito['items'] . ' producto(s) en MyC El Puente',
        'order_id' => 'ORD-' . $user_id . '-' . time(),
        'customer_email' => $_SESSION['user_email'] ?? ''
    ]);
    
    if (!$resultado['success']) {
        http_response_code(400);
        json_response(['error' => $resultado['error'] ?? 'Error al crear orden']);
    }
    
    // Guardar intención de pago en BD (para rastreo)
    $stmt = $pdo->prepare("
        INSERT INTO pagos (id_usuario, monto, metodo_pago, estado, referencia_externa, fecha_creacion)
        VALUES (?, ?, ?, 'pendiente', ?, NOW())
    ");
    $stmt->execute([
        $user_id,
        $total,
        $payment_method,
        $resultado['order_id'] ?? ''
    ]);
    
    // Responder con redirect a PayPal
    json_response([
        'success' => true,
        'redirect_url' => $resultado['approve_url'] ?? '',
        'is_demo' => $resultado['is_demo'] ?? false,
        'order_id' => $resultado['order_id'] ?? ''
    ]);
    
} catch (Exception $e) {
    error_log('Error en procesar_pago: ' . $e->getMessage());
    http_response_code(500);
    json_response(['error' => 'Error al procesar el pago']);
}

function json_response($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

?>
