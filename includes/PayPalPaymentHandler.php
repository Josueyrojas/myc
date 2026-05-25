<?php
/**
 * PayPal Payment Helper
 * Maneja la integración con PayPal para procesar pagos
 */

class PayPalPaymentHandler {
    private $config;
    private $mode;
    private $credentials;
    
    public function __construct() {
        $this->config = require dirname(__DIR__) . '/config/paypal.php';
        $this->mode = $this->config['mode'];
        $this->credentials = $this->config[$this->mode];
    }
    
    /**
     * Crea un orden de pago en PayPal (modo DEMO simulado)
     * 
     * @param array $datos Datos del pedido
     *   - amount: monto total
     *   - description: descripción
     *   - order_id: ID del pedido
     *   - customer_email: email del cliente
     * 
     * @return array Respuesta con detalles del pago
     */
    public function crearOrden($datos) {
        // Si estamos en demo mode, simular respuesta de PayPal
        if ($this->config['demo_mode']) {
            return $this->simularOrden($datos);
        }
        
        // Obtener access token
        $access_token = $this->obtenerAccessToken();
        if (!$access_token) {
            return [
                'success' => false,
                'error' => 'No se pudo obtener token de PayPal'
            ];
        }
        
        // Crear orden
        $orden = $this->crearOrdenPayPal($access_token, $datos);
        
        return $orden;
    }
    
    /**
     * Captura un pago autorizado en PayPal
     * 
     * @param string $order_id ID de la orden en PayPal
     * @return array Resultado de la captura
     */
    public function capturarPago($order_id) {
        if ($this->config['demo_mode']) {
            return [
                'success' => true,
                'message' => 'Pago capturado en modo demo',
                'transaction_id' => 'DEMO-' . time(),
                'status' => 'COMPLETED'
            ];
        }
        
        $access_token = $this->obtenerAccessToken();
        if (!$access_token) {
            return [
                'success' => false,
                'error' => 'No se pudo obtener token de PayPal'
            ];
        }
        
        $url = $this->credentials['api_endpoint'] . '/v2/checkout/orders/' . $order_id . '/capture';
        
        $response = $this->hacerRequestPayPal($url, 'POST', $access_token, json_encode([]));
        
        if ($response['http_code'] == 201) {
            $body = json_decode($response['body'], true);
            return [
                'success' => true,
                'message' => 'Pago procesado exitosamente',
                'transaction_id' => $body['id'] ?? '',
                'status' => $body['status'] ?? 'COMPLETED'
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Error al capturar pago'
        ];
    }
    
    /**
     * Obtiene el estado de una orden en PayPal
     * 
     * @param string $order_id ID de la orden
     * @return array Estado de la orden
     */
    public function obtenerEstadoOrden($order_id) {
        if ($this->config['demo_mode']) {
            return [
                'success' => true,
                'status' => 'COMPLETED',
                'id' => $order_id
            ];
        }
        
        $access_token = $this->obtenerAccessToken();
        if (!$access_token) {
            return ['success' => false, 'error' => 'No se pudo obtener token'];
        }
        
        $url = $this->credentials['api_endpoint'] . '/v2/checkout/orders/' . $order_id;
        $response = $this->hacerRequestPayPal($url, 'GET', $access_token);
        
        if ($response['http_code'] == 200) {
            $body = json_decode($response['body'], true);
            return [
                'success' => true,
                'status' => $body['status'] ?? 'UNKNOWN',
                'id' => $body['id'] ?? ''
            ];
        }
        
        return ['success' => false];
    }
    
    /**
     * ============== MÉTODOS PRIVADOS ==============
     */
    
    /**
     * Obtiene un access token de PayPal
     */
    private function obtenerAccessToken() {
        $url = $this->credentials['api_endpoint'] . '/v1/oauth2/token';
        
        $auth = base64_encode($this->credentials['client_id'] . ':' . $this->credentials['secret']);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . $auth,
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code == 200) {
            $body = json_decode($response, true);
            return $body['access_token'] ?? null;
        }
        
        return null;
    }
    
    /**
     * Crea una orden en PayPal
     */
    private function crearOrdenPayPal($access_token, $datos) {
        $url = $this->credentials['api_endpoint'] . '/v2/checkout/orders';
        
        $body = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $datos['order_id'] ?? '',
                    'amount' => [
                        'currency_code' => $this->config['currency'],
                        'value' => number_format($datos['amount'], 2, '.', '')
                    ],
                    'description' => $datos['description'] ?? 'Compra en MyC El Puente'
                ]
            ],
            'payer' => [
                'email_address' => $datos['customer_email'] ?? 'customer@example.com'
            ],
            'application_context' => [
                'return_url' => $this->config['success_url'],
                'cancel_url' => $this->config['cancel_url']
            ]
        ];
        
        $response = $this->hacerRequestPayPal($url, 'POST', $access_token, json_encode($body));
        
        if ($response['http_code'] == 201) {
            $body_response = json_decode($response['body'], true);
            
            // Buscar el link APPROVE
            $approve_link = '';
            foreach ($body_response['links'] ?? [] as $link) {
                if ($link['rel'] == 'approve') {
                    $approve_link = $link['href'];
                    break;
                }
            }
            
            return [
                'success' => true,
                'order_id' => $body_response['id'] ?? '',
                'status' => $body_response['status'] ?? '',
                'approve_url' => $approve_link
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Error al crear orden en PayPal'
        ];
    }
    
    /**
     * Simula una orden de PayPal (para modo DEMO)
     */
    private function simularOrden($datos) {
        return [
            'success' => true,
            'order_id' => 'DEMO-' . time(),
            'status' => 'CREATED',
            'approve_url' => '/public/tienda/payment-confirm.php?demo=1&amount=' . $datos['amount'],
            'is_demo' => true
        ];
    }
    
    /**
     * Hace un request a la API de PayPal
     */
    private function hacerRequestPayPal($url, $method, $access_token, $body = null) {
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        if ($body) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return [
            'body' => $response,
            'http_code' => $http_code
        ];
    }
}

?>
