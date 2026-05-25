<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../index.php');
}

$pdo = getDBConnection();
$id_proveedor = intval($_GET['id'] ?? 0);

if ($id_proveedor <= 0) {
    redirect('proveedores.php');
}

$stmt = $pdo->prepare("SELECT * FROM proveedores WHERE id_proveedor = ?");
$stmt->execute([$id_proveedor]);
$proveedor = $stmt->fetch();

if (!$proveedor) {
    redirect('proveedores.php?error=not_found');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitize($_POST['nombre'] ?? '');
    $contacto = sanitize($_POST['contacto'] ?? '');
    $telefono = sanitize($_POST['telefono'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $direccion = sanitize($_POST['direccion'] ?? '');
    
    if (empty($nombre)) {
        $error = 'El nombre es obligatorio';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE proveedores SET nombre = ?, contacto = ?, telefono = ?, email = ?, direccion = ?
                WHERE id_proveedor = ?
            ");
            $stmt->execute([$nombre, $contacto ?: null, $telefono ?: null, $email ?: null, $direccion ?: null, $id_proveedor]);
            redirect('proveedores.php?success=updated');
        } catch (PDOException $e) {
            $error = 'Error al actualizar';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Proveedor</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <nav class="sidebar" id="adminSidebar" aria-label="Menú lateral">
    <div class="sidebar-top">
        <div class="sidebar-brand">
            <i class="bi bi-shop"></i> SGIVPOS
        </div>
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir menú">
            <i class="bi bi-list"></i>
        </button>
    </div>

    <ul class="sidebar-menu">
        <li><a href="../dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li><a href="../dashboard_kpis.php"><i class="bi bi-graph-up-arrow"></i> KPIs</a></li>
        <li><a href="../producto/productos.php"><i class="bi bi-box-seam"></i> Productos</a></li>
        <li><a href="../categoria/categorias.php"><i class="bi bi-tags"></i> Categorías</a></li>
        <li><a href="../proveedor/proveedores.php"><i class="bi bi-truck"></i> Proveedores</a></li>
        <li><a href="../ventas.php"><i class="bi bi-cart-check"></i> POS</a></li>
        <li><a href="../reportes.php"><i class="bi bi-file-earmark-bar-graph"></i> Reportes</a></li>
        <?php if (isAdmin()): ?>
        <li><a href="../usuario/usuarios.php" <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'class="active"' : ''; ?>><i class="bi bi-people"></i> Usuarios</a></li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-user">
        <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
        <span><?php echo $_SESSION['user_name']; ?></span>
        <a href="../../logout.php"><i class="bi bi-box-arrow-right"></i> Salir</a>
    </div>
</nav>
<main class="main-content">
    <div class="container">
        <h1>Editar Proveedor</h1>
        <?php if (isset($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <div class="form-container">
            <form method="POST">
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" class="form-input" value="<?php echo htmlspecialchars($proveedor['nombre']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Contacto</label>
                    <input type="text" name="contacto" class="form-input" value="<?php echo htmlspecialchars($proveedor['contacto'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="tel" name="telefono" class="form-input" value="<?php echo htmlspecialchars($proveedor['telefono'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($proveedor['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Dirección</label>
                    <input type="text" name="direccion" class="form-input" value="<?php echo htmlspecialchars($proveedor['direccion'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-success">Guardar</button>
                <a href="proveedores.php" class="btn btn-warning">Cancelar</a>
            </form>
        </div>
    </div>
</main>
<script>
    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('sidebarToggle');

    toggle?.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });
</script>
</body>
</html>
