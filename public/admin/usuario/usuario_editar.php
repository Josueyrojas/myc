<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$pdo = getDBConnection();
$id_usuario = intval($_GET['id'] ?? 0);

if ($id_usuario <= 0) {
    redirect('usuarios.php');
}

// Obtener usuario
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
$stmt->execute([$id_usuario]);
$usuario = $stmt->fetch();

if (!$usuario) {
    redirect('usuarios.php?error=not_found');
}

// Obtener roles
$roles = $pdo->query("SELECT * FROM roles ORDER BY nombre_rol")->fetchAll();

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitize($_POST['nombre'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $id_rol = intval($_POST['id_rol'] ?? 0);
    $activo = isset($_POST['activo']) ? 1 : 0;
    $nueva_password = $_POST['nueva_password'] ?? '';
    
    if (empty($nombre) || empty($email) || $id_rol <= 0) {
        $error = 'Campos inválidos';
    } else {
        try {
            // Verificar email duplicado
            $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ? AND id_usuario != ?");
            $stmt->execute([$email, $id_usuario]);
            if ($stmt->fetch()) {
                $error = 'El email ya existe';
            } else {
                // Actualizar usuario
                if (!empty($nueva_password)) {
                    $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE usuarios 
                        SET nombre = ?, email = ?, password_hash = ?, id_rol = ?, activo = ?
                        WHERE id_usuario = ?
                    ");
                    $stmt->execute([$nombre, $email, $password_hash, $id_rol, $activo, $id_usuario]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE usuarios 
                        SET nombre = ?, email = ?, id_rol = ?, activo = ?
                        WHERE id_usuario = ?
                    ");
                    $stmt->execute([$nombre, $email, $id_rol, $activo, $id_usuario]);
                }
                
                redirect('usuarios.php?success=updated');
            }
        } catch (PDOException $e) {
            error_log("Error al actualizar usuario: " . $e->getMessage());
            $error = 'Error al actualizar';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - SGIVPOS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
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
        <li><a href="usuarios.php" <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'class="active"' : ''; ?>><i class="bi bi-people"></i> Usuarios</a></li>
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
        <h1 class="dashboard-title">
            <i class="bi bi-pencil-square"></i> Editar Usuario
        </h1>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nombre *</label>
                        <input type="text" name="nombre" class="form-input" 
                               value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-input" 
                               value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Rol *</label>
                        <select name="id_rol" class="form-select" required>
                            <?php foreach ($roles as $rol): ?>
                                <option value="<?php echo $rol['id_rol']; ?>"
                                        <?php echo $rol['id_rol'] == $usuario['id_rol'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($rol['nombre_rol']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nueva Contraseña (opcional)</label>
                        <input type="password" name="nueva_password" class="form-input" 
                               placeholder="Dejar en blanco para no cambiar" minlength="6">
                    </div>
                </div>

                <div class="form-group">
                    <label class="checkbox-container">
                        <input type="checkbox" name="activo" <?php echo $usuario['activo'] ? 'checked' : ''; ?>>
                        Usuario activo
                    </label>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="bi bi-save"></i> Guardar Cambios
                </button>
                <a href="usuarios.php" class="btn btn-warning">
                    <i class="bi bi-x-circle"></i> Cancelar
                </a>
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