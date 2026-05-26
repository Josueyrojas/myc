<?php
/**
 * PayPal Simulated Gateway
 * Sistema de pago simulado para pruebas locales
 * Sprint 7 - Integración PayPal
 */

class PayPalSimulator {
    
    private $transactionId;
    private $status;
    private $amount;
    private $currency = 'USD';
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->transactionId = 'PP-SIM-' . date('YmdHis') . '-' . rand(10000, 99999);
        $this->status = 'pending';
    }
    
    /**
     * Iniciar pago
     * Retorna URL de redirección simulada a PayPal
     */
    public function initiatPayment($orderId, $amount, $returnUrl, $cancelUrl) {
        $this->amount = $amount;
        
        // Simular token de paypal
        $token = base64_encode(json_encode([
            'order_id'   => $orderId,
            'amount'     => $amount,
            'timestamp'  => time(),
            'random'     => rand(100000, 999999)
        ]));
        
        // Guardar en sesión para validación posterior
        $_SESSION['paypal_token'] = $token;
        $_SESSION['paypal_order_id'] = $orderId;
        $_SESSION['paypal_amount'] = $amount;
        
        // Retornar URL simulada de PayPal
        $currentUrl = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        $baseUrl = rtrim($currentUrl, '/');
        
        return $baseUrl . '/public/payment/paypal_login.php?token=' . urlencode($token) 
               . '&return=' . urlencode($returnUrl)
               . '&cancel=' . urlencode($cancelUrl);
    }
    
    /**
     * Procesar pago (llamado después de que el usuario "autoriza" en PayPal)
     */
    public function processPayment($token) {
        try {
            // Validar token
            $decoded = json_decode(base64_decode($token), true);
            
            if (!$decoded || !isset($decoded['order_id'])) {
                throw new Exception("Token inválido");
            }
            
            // Simular validación de PayPal
            // En el mundo real, esto consultaría la API de PayPal
            $validation = $this->validateWithPayPal($decoded);
            
            if (!$validation) {
                throw new Exception("Validación de PayPal fallida");
            }
            
            // Generar respuesta exitosa
            return [
                'success'          => true,
                'transaction_id'   => $this->transactionId,
                'order_id'         => $decoded['order_id'],
                'amount'           => $decoded['amount'],
                'status'           => 'completed',
                'payment_method'   => 'paypal',
                'timestamp'        => date('Y-m-d H:i:s'),
                'message'          => 'Pago procesado exitosamente'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }
    
    /**
     * Validar pago con PayPal (simulado)
     */
    private function validateWithPayPal($decoded) {
        // En desarrollo, aceptar todos los pagos
        // En producción, hacer llamada a API de PayPal
        if (isset($decoded['order_id']) && isset($decoded['amount'])) {
            // Simular validación con 95% de éxito (5% para pruebas de error)
            return rand(1, 100) <= 95;
        }
        return false;
    }
    
    /**
     * Obtener detalles de transacción
     */
    public function getTransactionDetails($transactionId) {
        return [
            'transaction_id'   => $transactionId,
            'status'           => 'completed',
            'amount'           => $this->amount,
            'currency'         => $this->currency,
            'payment_method'   => 'paypal',
            'timestamp'        => date('Y-m-d H:i:s')
        ];
    }
}

/**
 * Función helper para iniciar pago PayPal
 */
function iniciarPagoPayPal($idOrden, $monto, $urlRetorno, $urlCancelacion) {
    $paypal = new PayPalSimulator();
    return $paypal->initiatPayment($idOrden, $monto, $urlRetorno, $urlCancelacion);
}

/**
 * Función helper para procesar respuesta de PayPal
 */
function procesarPagoPayPal($token) {
    $paypal = new PayPalSimulator();
    return $paypal->processPayment($token);
}
?>
