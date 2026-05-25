<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('categorias.php');
}

$nombre = sanitize($_POST['nombre'] ?? '');
$descripcion = sanitize($_POST['descripcion'] ?? '');

if (empty($nombre)) {
    redirect('categorias.php?error=invalid');
}

try {
    $pdo = getDBConnection();
    
    // Verificar si ya existe
    $stmt = $pdo->prepare("SELECT id_categoria FROM categorias WHERE nombre = ?");
    $stmt->execute([$nombre]);
    if ($stmt->fetch()) {
        redirect('categorias.php?error=exists');
    }
    
    // Insertar categoría
    $stmt = $pdo->prepare("
        INSERT INTO categorias (nombre, descripcion, activo)
        VALUES (?, ?, TRUE)
    ");
    $stmt->execute([$nombre, $descripcion ?: null]);
    
    redirect('categorias.php?success=added');
    
} catch (PDOException $e) {
    error_log("Error al agregar categoría: " . $e->getMessage());
    redirect('categorias.php?error=system');
}
?>