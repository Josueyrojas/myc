<?php
require_once __DIR__ . '/../app/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$email = sanitize($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    redirect('login.php?error=empty');
}

try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        SELECT u.*, r.nombre_rol 
        FROM usuarios u
        JOIN roles r ON u.id_rol = r.id_rol
        WHERE u.email = ? AND u.activo = TRUE
    ");
    
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        redirect('login.php?error=invalid');
    }
    
    // Verificar contraseña
    // Nota: Las contraseñas en la BD están hasheadas con password_hash()
    // Para testing usamos "admin123", "cliente123", etc.
    if (!password_verify($password, $user['password_hash'])) {
        redirect('login.php?error=invalid');
    }
    
    // Iniciar sesión
    $_SESSION['user_id'] = $user['id_usuario'];
    $_SESSION['user_name'] = $user['nombre'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['nombre_rol'];
    $_SESSION['role_id'] = $user['id_rol'];
    
    // Verificar si hay redirección pendiente
    if (isset($_POST['redirect']) && $_POST['redirect'] === 'add_to_cart' && isset($_POST['product'])) {
        // Agregar producto al carrito automáticamente
        $id_producto = intval($_POST['product']);
        
        if ($user['nombre_rol'] === 'cliente') {
            // Verificar stock
            $stmt = $pdo->prepare("SELECT stock_actual FROM productos WHERE id_producto = ? AND activo = TRUE");
            $stmt->execute([$id_producto]);
            $producto = $stmt->fetch();
            
            if ($producto && $producto['stock_actual'] > 0) {
                // Agregar al carrito
                $stmt = $pdo->prepare("
                    INSERT INTO carrito (id_usuario, id_producto, cantidad) 
                    VALUES (?, ?, 1)
                    ON DUPLICATE KEY UPDATE cantidad = cantidad + 1
                ");
                $stmt->execute([$_SESSION['user_id'], $id_producto]);
            }
            
            redirect('tienda/carrito.php?success=added');
        }
    }
    
    // Redirigir según el rol
    switch ($user['nombre_rol']) {
        case 'administrador':
        case 'gerente':
        case 'vendedor':
            redirect('admin/dashboard.php');
            break;
        case 'cliente':
            redirect('../index.php');
            break;
        default:
            redirect('login.php?error=role');
    }
    
} catch (PDOException $e) {
    error_log("Error en login: " . $e->getMessage());
    redirect('login.php?error=system');
}
?>
