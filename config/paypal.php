<?php
/**
 * Configuración de PayPal
 * 
 * NOTA: Para usar PayPal en producción, obtén credenciales reales de:
 * https://developer.paypal.com/
 * 
 * Para este proyecto, usamos modo SANDBOX (prueba)
 */

return [
    // Modo: 'sandbox' o 'production'
    'mode' => getenv('PAYPAL_MODE') ?? 'sandbox',
    
    // Sandbox Credentials (Pruebas)
    'sandbox' => [
        'client_id'     => getenv('PAYPAL_SANDBOX_CLIENT_ID') ?? 'sb-client-id',
        'secret'        => getenv('PAYPAL_SANDBOX_SECRET') ?? 'sb-secret',
        'api_endpoint'  => 'https://api-m.sandbox.paypal.com',
    ],
    
    // Production Credentials (Producción - cambiar en .env)
    'production' => [
        'client_id'     => getenv('PAYPAL_PROD_CLIENT_ID') ?? 'your-prod-client-id',
        'secret'        => getenv('PAYPAL_PROD_SECRET') ?? 'your-prod-secret',
        'api_endpoint'  => 'https://api-m.paypal.com',
    ],
    
    // Return URLs
    'return_url'        => getenv('APP_URL') ?? 'https://localhost:8000',
    'success_url'       => getenv('APP_URL') ?? 'https://localhost:8000' . '/public/tienda/payment-success.php',
    'cancel_url'        => getenv('APP_URL') ?? 'https://localhost:8000' . '/public/tienda/payment-cancel.php',
    
    // Currency
    'currency'          => 'USD',
    
    // Demo mode: Si está en true, simula pagos sin ir a PayPal
    'demo_mode'         => getenv('PAYPAL_DEMO_MODE') ?? true,
];
?>
