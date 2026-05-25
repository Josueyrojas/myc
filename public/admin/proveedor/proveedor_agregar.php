<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('proveedores.php');
}

$nombre = sanitize($_POST['nombre'] ?? '');
$contacto = sanitize($_POST['contacto'] ?? '');
$telefono = sanitize($_POST['telefono'] ?? '');
$email = sanitize($_POST['email'] ?? '');
$direccion = sanitize($_POST['direccion'] ?? '');

if (empty($nombre)) {
    redirect('proveedores.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO proveedores (nombre, contacto, telefono, email, direccion, activo)
        VALUES (?, ?, ?, ?, ?, TRUE)
    ");
    
    $stmt->execute([
        $nombre,
        $contacto ?: null,
        $telefono ?: null,
        $email ?: null,
        $direccion ?: null
    ]);
    
    redirect('proveedores.php?success=added');
    
} catch (PDOException $e) {
    error_log("Error al agregar proveedor: " . $e->getMessage());
    redirect('proveedores.php?error=system');
}
?>
