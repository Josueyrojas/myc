<?php
/**
 * PayPal REST API Integration - Sandbox Mode
 * Integración real de PayPal para ambiente de pruebas
 */

class PayPalRest {
    private $clientId;
    private $clientSecret;
    private $mode;
    private $apiUrl;
    private $accessToken;
    
    public function __construct($clientId, $clientSecret, $mode = 'sandbox') {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->mode = $mode;
        
        $this->apiUrl = $mode === 'sandbox' 
            ? 'https://api-m.sandbox.paypal.com'
            : 'https://api-m.paypal.com';
    }
    
    /**
     * Obtener token de acceso
     */
    private function getAccessToken() {
        if ($this->accessToken) {
            return $this->accessToken;
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl . '/v1/oauth2/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, $this->clientId . ':' . $this->clientSecret);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            $this->accessToken = $data['access_token'];
            return $this->accessToken;
        }
        
        throw new Exception('Error al obtener token de PayPal: ' . $response);
    }
    
    /**
     * Crear orden
     */
    public function createOrder($orderData) {
        $accessToken = $this->getAccessToken();
        
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'amount' => [
                        'currency_code' => $orderData['currency'] ?? 'USD',
                        'value' => number_format($orderData['amount'], 2, '.', '')
                    ],
                    'description' => $orderData['description'] ?? 'SGIVPOS - Compra'
                ]
            ],
            'application_context' => [
                'brand_name' => 'SGIVPOS - MyC El Puente',
                'user_action' => 'PAY_NOW',
                'return_url' => $orderData['return_url'],
                'cancel_url' => $orderData['cancel_url']
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl . '/v2/checkout/orders');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 201) {
            return json_decode($response, true);
        }
        
        throw new Exception('Error al crear orden en PayPal: ' . $response);
    }
    
    /**
     * Capturar orden
     */
    public function captureOrder($orderId) {
        $accessToken = $this->getAccessToken();
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl . '/v2/checkout/orders/' . $orderId . '/capture');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 201) {
            return json_decode($response, true);
        }
        
        throw new Exception('Error al capturar pago en PayPal: ' . $response);
    }
    
    /**
     * Obtener detalles de orden
     */
    public function getOrder($orderId) {
        $accessToken = $this->getAccessToken();
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl . '/v2/checkout/orders/' . $orderId);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            return json_decode($response, true);
        }
        
        throw new Exception('Error al obtener orden de PayPal: ' . $response);
    }
}

/**
 * Helper para iniciar pago PayPal
 */
function iniciarPagoPayPalReal($monto, $descripcion, $returnUrl, $cancelUrl) {
    try {
        $clientId = getenv('PAYPAL_CLIENT_ID');
        $clientSecret = getenv('PAYPAL_CLIENT_SECRET');
        $mode = getenv('PAYPAL_MODE') ?? 'sandbox';
        
        if (!$clientId || !$clientSecret) {
            throw new Exception('Credenciales de PayPal no configuradas');
        }
        
        $paypal = new PayPalRest($clientId, $clientSecret, $mode);
        
        $orderData = [
            'amount' => $monto,
            'description' => $descripcion,
            'currency' => getenv('PAYPAL_CURRENCY') ?? 'USD',
            'return_url' => $returnUrl,
            'cancel_url' => $cancelUrl
        ];
        
        $order = $paypal->createOrder($orderData);
        
        if (isset($order['id'])) {
            // Guardar orden en sesión para verificación posterior
            $_SESSION['paypal_order_id'] = $order['id'];
            
            // Buscar el link de aprobación
            foreach ($order['links'] as $link) {
                if ($link['rel'] === 'approve') {
                    return $link['href'];
                }
            }
        }
        
        throw new Exception('No se pudo obtener URL de PayPal');
        
    } catch (Exception $e) {
        error_log('Error PayPal: ' . $e->getMessage());
        throw $e;
    }
}

/**
 * Procesar pago de PayPal
 */
function procesarPagoPayPalReal($orderId) {
    try {
        $clientId = getenv('PAYPAL_CLIENT_ID');
        $clientSecret = getenv('PAYPAL_CLIENT_SECRET');
        $mode = getenv('PAYPAL_MODE') ?? 'sandbox';
        
        $paypal = new PayPalRest($clientId, $clientSecret, $mode);
        
        // Capturar el pago
        $result = $paypal->captureOrder($orderId);
        
        if ($result['status'] === 'COMPLETED') {
            return [
                'success' => true,
                'order_id' => $orderId,
                'transaction_id' => $result['id'],
                'status' => 'completed',
                'payer_email' => $result['payer']['email_address'] ?? '',
                'amount' => $result['purchase_units'][0]['amount']['value'] ?? 0
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Pago no completado',
            'status' => $result['status'] ?? 'unknown'
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
?>
