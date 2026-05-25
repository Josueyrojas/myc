<?php
// Configuración de conexión a la base de datos
// Soporta variables de entorno para deploy (Sprint 8)

// Cargar variables de entorno desde .env si existe
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($k, $v) = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if (!isset($_ENV[$k])) $_ENV[$k] = $v;
        if (getenv($k) === false) putenv("$k=$v");
    }
}

define('DB_HOST', getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? 'db'));
define('DB_NAME', getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'pos_database'));
define('DB_USER', getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'pos_user'));
define('DB_PASS', getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? 'pos_password'));
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('BASE_URL', getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? 'http://localhost:8081'));
define('SITE_NAME', 'SGIVPOS - Sistema de Inventario y Ventas');

// Configuración de sesiones
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// Función para conectar a la base de datos
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Error de conexión a BD: " . $e->getMessage());
        die("Error de conexión a la base de datos. Intente más tarde.");
    }
}

// Función para verificar si el usuario está autenticado
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Función para obtener el rol del usuario
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

// Función para obtener el nombre del usuario
function getUserName() {
    return $_SESSION['user_name'] ?? 'Usuario';
}

// Función para obtener el ID del usuario
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Función para verificar si es administrador
function isAdmin() {
    return getUserRole() === 'administrador';
}

// Función para verificar si es gerente
function isGerente() {
    return getUserRole() === 'gerente';
}

// Función para verificar si es vendedor
function isVendedor() {
    return getUserRole() === 'vendedor';
}

// Función para verificar si es cliente
function isCliente() {
    return getUserRole() === 'cliente';
}

// Función para redirigir
function redirect($url) {
    header("Location: $url");
    exit();
}

// Función para sanitizar entrada
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}
?>
