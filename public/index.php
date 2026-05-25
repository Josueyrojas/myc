<?php
/**
 * Punto de Entrada Unificado - SGIVPOS Reestructurado
 * Ubicación: public/index.php
 * 
 * Este archivo reemplaza el anterior y actúa como punto de entrada único
 * MANTIENE 100% compatibilidad con tus archivos PHP originales
 * 
 * Mejora: Carga automática de config + rutas a archivos existentes
 */

// ============================================================
// CONFIGURACIÓN INICIAL
// ============================================================

date_default_timezone_set('America/Mexico_City');

// Definir rutas
define('ROOT_PATH', dirname(dirname(__FILE__)));
define('APP_PATH', ROOT_PATH . '/app');
define('API_PATH', ROOT_PATH . '/api');
define('PUBLIC_PATH', ROOT_PATH . '/public');

// ============================================================
// CARGAR DEPENDENCIAS COMUNES
// ============================================================

// Cargar .env
if (file_exists(ROOT_PATH . '/.env')) {
    $_ENV = array_merge($_ENV ?? [], parse_ini_file(ROOT_PATH . '/.env'));
}

// Cargar configuración de BD
if (file_exists(APP_PATH . '/config/database.php')) {
    require_once APP_PATH . '/config/database.php';
} elseif (file_exists(ROOT_PATH . '/config/database.php')) {
    require_once ROOT_PATH . '/config/database.php';
}

// ============================================================
// RUTEO INTELIGENTE
// ============================================================

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestUri = str_replace('/public', '', $requestUri);
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Si es una solicitud a la raíz, mostrar dashboard o tienda
if ($requestUri === '/' || $requestUri === '') {
    if (isset($_SESSION['usuario_id'])) {
        // Mostrar dashboard
        require PUBLIC_PATH . '/views/admin/admin/dashboard.php';
    } else {
        // Mostrar tienda pública
        require PUBLIC_PATH . '/views/tienda/index.php';
    }
    exit;
}

// ============================================================
// RUTEO A ARCHIVOS API EXISTENTES
// ============================================================

// Detectar si es una solicitud a API
if (strpos($requestUri, '/api/') === 0) {
    // Extraer el módulo de la ruta: /api/usuarios → usuarios
    preg_match('#/api/([a-z_]+)#', $requestUri, $matches);
    
    if (!empty($matches[1])) {
        $module = $matches[1];
        
        // Intenta cargar el archivo API correspondiente
        $apiFile = API_PATH . '/endpoints/' . $module . '.php';
        
        if (file_exists($apiFile)) {
            // Cargar el archivo API existente
            require_once $apiFile;
            exit;
        }
    }
    
    // Si no encuentra el archivo, retornar 404
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Endpoint no encontrado: ' . $requestUri
    ]);
    exit;
}

// ============================================================
// RUTEO A VISTAS PÚBLICAS
// ============================================================

// Vistas de tienda pública
if (strpos($requestUri, '/tienda') === 0 || strpos($requestUri, '/carrito') === 0) {
    preg_match('#/([a-z_-]+)#', $requestUri, $matches);
    $view = $matches[1] ?? 'index';
    
    $viewFile = PUBLIC_PATH . '/views/tienda/' . $view . '.php';
    if (file_exists($viewFile)) {
        require $viewFile;
        exit;
    }
}

// Vistas de admin
if (strpos($requestUri, '/admin') === 0) {
    preg_match('#/admin/([a-z_]+)#', $requestUri, $matches);
    $section = $matches[1] ?? 'dashboard';
    
    $viewFile = PUBLIC_PATH . '/views/admin/' . $section . '/' . $section . '.php';
    if (!file_exists($viewFile)) {
        $viewFile = PUBLIC_PATH . '/views/admin/admin/dashboard.php';
    }
    
    if (file_exists($viewFile)) {
        require $viewFile;
        exit;
    }
}

// Vistas de autenticación
if (strpos($requestUri, '/auth') === 0 || strpos($requestUri, '/login') === 0) {
    preg_match('#/(?:auth/)?([a-z_-]+)#', $requestUri, $matches);
    $view = $matches[1] ?? 'login';
    
    $viewFile = PUBLIC_PATH . '/views/auth/' . $view . '.php';
    if (file_exists($viewFile)) {
        require $viewFile;
        exit;
    }
}

// ============================================================
// FALLBACK: SERVIR ARCHIVOS ESTÁTICOS
// ============================================================

// CSS
if (strpos($requestUri, '/css') === 0) {
    preg_match('#/css/(.+)#', $requestUri, $matches);
    if (!empty($matches[1])) {
        $file = PUBLIC_PATH . '/css/' . $matches[1];
        if (file_exists($file)) {
            header('Content-Type: text/css');
            readfile($file);
            exit;
        }
    }
}

// JS
if (strpos($requestUri, '/js') === 0) {
    preg_match('#/js/(.+)#', $requestUri, $matches);
    if (!empty($matches[1])) {
        $file = PUBLIC_PATH . '/js/' . $matches[1];
        if (file_exists($file)) {
            header('Content-Type: application/javascript');
            readfile($file);
            exit;
        }
    }
}

// Librerías (FPDF, PHPMailer, etc)
if (strpos($requestUri, '/lib') === 0) {
    preg_match('#/lib/(.+)#', $requestUri, $matches);
    if (!empty($matches[1])) {
        $file = PUBLIC_PATH . '/lib/' . $matches[1];
        if (file_exists($file)) {
            readfile($file);
            exit;
        }
    }
}

// ============================================================
// ÚLTIMA OPCIÓN: ARCHIVO NO ENCONTRADO
// ============================================================

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>404 - No Encontrado</title>
    <style>
        body { font-family: Arial; text-align: center; padding: 50px; background: #f0f0f0; }
        h1 { color: #333; }
        p { color: #666; }
    </style>
</head>
<body>
    <h1>404 - Página No Encontrada</h1>
    <p>La ruta solicitada no existe: <code><?php echo htmlspecialchars($requestUri); ?></code></p>
    <p><a href="/">Ir a inicio</a></p>
</body>
</html>
<?php
?>
