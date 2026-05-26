<?php
/**
 * PayPal Simulated Login/Authorization Page
 * Simula la interfaz de PayPal para que el usuario "autorize" el pago
 */

session_start();

$token = $_GET['token'] ?? null;
$returnUrl = $_GET['return'] ?? null;
$cancelUrl = $_GET['cancel'] ?? null;

if (!$token || !$returnUrl) {
    die('Parámetros inválidos');
}

// Decodificar información del pago
$paymentInfo = json_decode(base64_decode($token), true);

// Si es POST, el usuario está autorizando el pago
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Guardar token en sesión
    $_SESSION['paypal_authorized'] = true;
    $_SESSION['paypal_token'] = $token;
    
    // Redirigir de vuelta a la app
    header('Location: ' . $returnUrl . '?token=' . urlencode($token));
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PayPal - Confirmar Pago</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 500px;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        
        .header {
            background: #003087;
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .content {
            padding: 30px;
        }
        
        .alert {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            color: #856404;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        
        .alert i {
            font-size: 18px;
            flex-shrink: 0;
        }
        
        .payment-summary {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .summary-item label {
            color: #6c757d;
            font-size: 14px;
        }
        
        .summary-item .value {
            font-weight: 600;
            color: #212529;
        }
        
        .total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 2px solid #dee2e6;
            margin-top: 15px;
        }
        
        .total label {
            font-size: 16px;
            font-weight: 600;
        }
        
        .total .amount {
            font-size: 24px;
            font-weight: bold;
            color: #003087;
        }
        
        .login-form {
            margin-top: 25px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #212529;
            font-weight: 500;
            font-size: 14px;
        }
        
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #003087;
            box-shadow: 0 0 0 3px rgba(0, 48, 135, 0.1);
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        
        .btn-authorize {
            background: #0070ba;
            color: white;
        }
        
        .btn-authorize:hover {
            background: #005ea6;
            box-shadow: 0 4px 12px rgba(0, 112, 186, 0.3);
        }
        
        .btn-cancel {
            background: #f3f3f3;
            color: #212529;
            border: 1px solid #dee2e6;
        }
        
        .btn-cancel:hover {
            background: #e9ecef;
        }
        
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            padding: 12px;
            background: #e7f3ff;
            border-radius: 6px;
            color: #003087;
            font-size: 13px;
        }
        
        .security-badge i {
            font-size: 16px;
        }
        
        .demo-badge {
            background: #fff3cd;
            border: 2px solid #ffc107;
            color: #856404;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }
        
        .demo-badge i {
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <!-- Header -->
            <div class="header">
                <h1>PayPal</h1>
                <p>Confirmar tu pago seguro</p>
            </div>
            
            <!-- Content -->
            <div class="content">
                <!-- Demo Badge -->
                <div class="demo-badge">
                    <i class="bi bi-info-circle-fill"></i>
                    <strong>Modo Simulado:</strong> Este es un pago de prueba para demostración
                </div>
                
                <!-- Alert -->
                <div class="alert">
                    <i class="bi bi-shield-check"></i>
                    <div>
                        <strong>Conexión Segura</strong><br>
                        <small>Tus datos están protegidos con encriptación SSL de PayPal</small>
                    </div>
                </div>
                
                <!-- Resumen de Pago -->
                <div class="payment-summary">
                    <div class="summary-item">
                        <label><i class="bi bi-receipt"></i> ID de Orden:</label>
                        <span class="value"><?php echo htmlspecialchars($paymentInfo['order_id'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="summary-item">
                        <label><i class="bi bi-calendar"></i> Fecha:</label>
                        <span class="value"><?php echo date('d/m/Y H:i'); ?></span>
                    </div>
                    <div class="summary-item">
                        <label><i class="bi bi-shop"></i> Tienda:</label>
                        <span class="value">MyC El Puente</span>
                    </div>
                    <div class="total">
                        <label><i class="bi bi-cash-coin"></i> Total a Pagar:</label>
                        <div class="amount">$<?php echo number_format($paymentInfo['amount'] ?? 0, 2); ?></div>
                    </div>
                </div>
                
                <!-- Formulario de Login (simulado) -->
                <form method="POST" class="login-form">
                    <h3 style="margin-bottom: 20px; color: #212529;">Acceder a tu Cuenta PayPal</h3>
                    
                    <div class="form-group">
                        <label for="email"><i class="bi bi-envelope"></i> Correo Electrónico</label>
                        <input type="email" id="email" name="email" placeholder="tu@correo.com" required value="demo@paypal.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="password"><i class="bi bi-lock"></i> Contraseña</label>
                        <input type="password" id="password" name="password" placeholder="••••••••" required value="demo123">
                    </div>
                    
                    <!-- Botones -->
                    <div class="button-group">
                        <button type="button" class="btn btn-cancel" onclick="cancelPayment()">
                            <i class="bi bi-x-circle"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-authorize">
                            <i class="bi bi-check-circle"></i> Autorizar Pago
                        </button>
                    </div>
                </form>
                
                <!-- Security Badge -->
                <div class="security-badge">
                    <i class="bi bi-shield-lock"></i>
                    Conexión segura verificada por PayPal
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function cancelPayment() {
            const cancelUrl = '<?php echo htmlspecialchars($cancelUrl); ?>';
            if (cancelUrl) {
                window.location.href = cancelUrl;
            } else {
                history.back();
            }
        }
    </script>
</body>
</html>
