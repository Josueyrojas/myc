<?php
/**
 * Pago Cancelado
 * Archivo: public/tienda/payment-cancel.php
 */

require_once '../../config/database.php';

if (!isLoggedIn() || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'cliente') {
    redirect('../login.php');
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Cancelado - MyC El Puente</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .cancel-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #C62828 0%, #7B1FA2 100%);
            padding: 20px;
        }
        
        .cancel-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .cancel-icon {
            font-size: 80px;
            color: #C62828;
            margin-bottom: 20px;
        }
        
        .cancel-card h1 {
            color: #212121;
            margin-bottom: 15px;
        }
        
        .cancel-card p {
            color: #757575;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            justify-content: center;
            flex-wrap: wrap;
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
    <div class="cancel-container">
        <div class="cancel-card">
            <div class="cancel-icon">
                <i class="bi bi-x-circle"></i>
            </div>
            <h1>Pago Cancelado</h1>
            <p>Tu transacción de pago fue cancelada. Tu carrito sigue disponible con todos tus artículos.</p>
            <p>Puedes intentar de nuevo cuando estés listo para completar tu compra.</p>
            
            <div class="button-group">
                <a href="carrito.php" class="btn btn-primary">
                    <i class="bi bi-cart3"></i> Volver al Carrito
                </a>
                <a href="../../index.php" class="btn btn-secondary">
                    <i class="bi bi-house"></i> Ir a Inicio
                </a>
            </div>
        </div>
    </div>
</body>
</html>
