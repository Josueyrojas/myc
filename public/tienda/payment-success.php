<?php
/**
 * Confirmación de Pago Exitoso
 * Archivo: public/tienda/payment-success.php
 */

require_once '../../config/database.php';

if (!isLoggedIn() || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'cliente') {
    redirect('../login.php');
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$order_id = $_GET['token'] ?? $_GET['order_id'] ?? '';
$demo = $_GET['demo'] ?? false;

try {
    if ($demo) {
        // Modo demostración: crear venta simulada
        $stmt = $pdo->prepare("
            SELECT 
                SUM(c.cantidad * p.precio_venta) as total,
                c.id_usuario
            FROM carrito c
            JOIN productos p ON c.id_producto = p.id_producto
            WHERE c.id_usuario = ?
            GROUP BY c.id_usuario
        ");
        $stmt->execute([$user_id]);
        $carrito_info = $stmt->fetch();
        
        if ($carrito_info && $carrito_info['total'] > 0) {
            // Crear venta
            $stmt = $pdo->prepare("
                INSERT INTO ventas (id_usuario, total, estado, fecha_hora)
                VALUES (?, ?, 'completada', NOW())
            ");
            $stmt->execute([$user_id, $carrito_info['total']]);
            $venta_id = $pdo->lastInsertId();
            
            // Obtener items del carrito
            $stmt = $pdo->prepare("
                SELECT c.id_producto, c.cantidad, p.precio_venta
                FROM carrito c
                JOIN productos p ON c.id_producto = p.id_producto
                WHERE c.id_usuario = ?
            ");
            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll();
            
            // Crear detalles de venta
            foreach ($items as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO detalles_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $subtotal = $item['cantidad'] * $item['precio_venta'];
                $stmt->execute([$venta_id, $item['id_producto'], $item['cantidad'], $item['precio_venta'], $subtotal]);
                
                // Actualizar stock
                $stmt = $pdo->prepare("
                    UPDATE productos SET stock_actual = stock_actual - ?
                    WHERE id_producto = ?
                ");
                $stmt->execute([$item['cantidad'], $item['id_producto']]);
            }
            
            // Vaciar carrito
            $pdo->prepare("DELETE FROM carrito WHERE id_usuario = ?")->execute([$user_id]);
            
            $success_message = "¡Pago completado exitosamente en modo DEMO! Venta ID: " . $venta_id;
        }
    }
    
} catch (Exception $e) {
    error_log('Error en payment-success: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Exitoso - MyC El Puente</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .success-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2E7D32 0%, #1B5E20 100%);
            padding: 20px;
        }
        
        .success-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .success-icon {
            font-size: 80px;
            color: #2E7D32;
            margin-bottom: 20px;
        }
        
        .success-card h1 {
            color: #212121;
            margin-bottom: 15px;
        }
        
        .success-card p {
            color: #757575;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            justify-content: center;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #F5F5F5;
            color: #212121;
            border: 2px solid #E0E0E0;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-card">
            <div class="success-icon">
                <i class="bi bi-check-circle"></i>
            </div>
            <h1>¡Pago Exitoso!</h1>
            <p><?php echo htmlspecialchars($success_message ?? 'Tu pago ha sido procesado correctamente.'); ?></p>
            <p>Recibirás un correo de confirmación pronto con los detalles de tu compra.</p>
            
            <div class="button-group">
                <a href="../../index.php" class="btn btn-secondary">
                    <i class="bi bi-house"></i> Ir a Inicio
                </a>
                <a href="mis-compras.php" class="btn btn-primary">
                    <i class="bi bi-bag-check"></i> Ver mis Compras
                </a>
            </div>
        </div>
    </div>
</body>
</html>
