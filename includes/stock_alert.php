<?php
/**
 * Stock Alert System
 * Notifica a administradores cuando el stock está bajo
 * Sprint 6
 */

require_once dirname(__DIR__) . '/includes/email_helper.php';

/**
 * Verifica productos con stock bajo y envía alertas
 * 
 * @param PDO $pdo Conexión a la base de datos
 * @param int $id_producto ID del producto (opcional, si es null revisa todos)
 * @return int Número de alertas enviadas
 */
function verificarYalertarStockBajo($pdo, $id_producto = null) {
    $alertasEnviadas = 0;
    
    try {
        // Consulta de productos con stock bajo
        if ($id_producto) {
            $sql = "SELECT id_producto, nombre, stock_actual, stock_minimo 
                    FROM productos 
                    WHERE id_producto = ? AND stock_actual < stock_minimo AND activo = TRUE";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id_producto]);
        } else {
            $sql = "SELECT id_producto, nombre, stock_actual, stock_minimo 
                    FROM productos 
                    WHERE stock_actual < stock_minimo AND activo = TRUE";
            $stmt = $pdo->query($sql);
        }
        
        $productosConStockBajo = $stmt->fetchAll();
        
        if (empty($productosConStockBajo)) {
            return 0;
        }
        
        // Obtener emails de administradores
        $stmtAdmins = $pdo->query("
            SELECT u.email, u.nombre 
            FROM usuarios u 
            JOIN roles r ON u.id_rol = r.id_rol 
            WHERE r.nombre_rol = 'administrador' AND u.activo = TRUE
        ");
        $administradores = $stmtAdmins->fetchAll();
        
        // Enviar alertas
        foreach ($productosConStockBajo as $producto) {
            $asunto = "⚠️ Alerta de Stock Bajo - " . $producto['nombre'];
            $cuerpo = plantillaAlertaStock(
                $producto['nombre'],
                $producto['stock_actual'],
                $producto['stock_minimo']
            );
            
            // Enviar a cada administrador
            foreach ($administradores as $admin) {
                if (enviarCorreo($admin['email'], $asunto, $cuerpo)) {
                    error_log("Alerta de stock enviada a {$admin['email']} para producto {$producto['nombre']}");
                    $alertasEnviadas++;
                }
            }
        }
        
    } catch (Exception $e) {
        error_log("Error en verificarYalertarStockBajo: " . $e->getMessage());
    }
    
    return $alertasEnviadas;
}

/**
 * Registra un evento de alerta de stock (para auditoría)
 */
function registrarAlertaStock($pdo, $id_producto, $stock_actual, $stock_minimo) {
    try {
        $sql = "INSERT INTO alertas_stock (id_producto, stock_actual, stock_minimo, fecha_alerta)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE fecha_alerta = NOW()";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_producto, $stock_actual, $stock_minimo]);
    } catch (Exception $e) {
        error_log("Error al registrar alerta: " . $e->getMessage());
    }
}

?>
