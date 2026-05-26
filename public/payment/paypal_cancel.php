<?php
/**
 * PayPal Cancel Handler
 * Usuario canceló el pago en la página de PayPal
 */

session_start();

// Limpiar sesión de PayPal
unset($_SESSION['paypal_token']);
unset($_SESSION['paypal_order_id']);
unset($_SESSION['paypal_amount']);
unset($_SESSION['paypal_authorized']);

// Marcar orden como cancelada si existe
if (isset($_SESSION['paypal_order_id'])) {
    try {
        require_once '../../config/database.php';
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("
            UPDATE ordenes_paypal 
            SET estado = 'cancelada'
            WHERE id_orden = ? AND id_usuario = ?
        ");
        $stmt->execute([$_SESSION['paypal_order_id'], $_SESSION['user_id'] ?? null]);
    } catch (Exception $e) {
        error_log('Error al marcar orden como cancelada: ' . $e->getMessage());
    }
}

// Redirigir a checkout con mensaje
header('Location: ../tienda/checkout.php?cancelled=1');
exit;
?>
