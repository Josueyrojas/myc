<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$pdo = getDBConnection();

// Obtener usuarios con sus roles
$stmt = $pdo->query("
    SELECT u.*, r.nombre_rol 
    FROM usuarios u
    LEFT JOIN roles r ON u.id_rol = r.id_rol
    ORDER BY u.fecha_creacion DESC
");
$usuarios = $stmt->fetchAll();

// Obtener roles para el formulario
$roles = $pdo->query("SELECT * FROM roles ORDER BY nombre_rol")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios</title>
    <link rel="stylesheet" href="../../css/styles.css">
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
        <li><a href="../dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li><a href="../dashboard_kpis.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard_kpis.php' ? 'class="active"' : ''; ?>><i class="bi bi-graph-up-arrow"></i> KPIs</a></li>
        <li><a href="../producto/productos.php" <?php echo basename($_SERVER['PHP_SELF']) == 'productos.php' ? 'class="active"' : ''; ?>><i class="bi bi-box-seam"></i> Productos</a></li>
        <li><a href="../categoria/categorias.php" <?php echo basename($_SERVER['PHP_SELF']) == 'categorias.php' ? 'class="active"' : ''; ?>><i class="bi bi-tags"></i> Categorías</a></li>
        <li><a href="../proveedor/proveedores.php" <?php echo basename($_SERVER['PHP_SELF']) == 'proveedores.php' ? 'class="active"' : ''; ?>><i class="bi bi-truck"></i> Proveedores</a></li>
        <li><a href="../ventas.php" <?php echo basename($_SERVER['PHP_SELF']) == 'ventas.php' ? 'class="active"' : ''; ?>><i class="bi bi-cart-check"></i> POS</a></li>
        <li><a href="../reportes.php" <?php echo basename($_SERVER['PHP_SELF']) == 'reportes.php' ? 'class="active"' : ''; ?>><i class="bi bi-file-earmark-bar-graph"></i> Reportes</a></li>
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
            <i class="bi bi-people"></i>
            Gestión de Usuarios
        </h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i>
                <?php 
                if ($_GET['success'] === 'added') echo 'Usuario agregado exitosamente';
                elseif ($_GET['success'] === 'updated') echo 'Usuario actualizado exitosamente';
                elseif ($_GET['success'] === 'deleted') echo 'Usuario eliminado exitosamente';
                ?>
            </div>
        <?php endif; ?>

        <!-- Formulario para agregar usuario -->
        <div class="form-container">
            <h2 style="margin-bottom: 20px;">
                <i class="bi bi-person-plus"></i>
                Agregar Nuevo Usuario
            </h2>
            
            <form action="usuario_agregar.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-person"></i> Nombre Completo *
                        </label>
                        <input type="text" name="nombre" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-envelope"></i> Email *
                        </label>
                        <input type="email" name="email" class="form-input" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-lock"></i> Contraseña *
                        </label>
                        <input type="password" name="password" class="form-input" required minlength="6">
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-shield-check"></i> Rol *
                        </label>
                        <select name="id_rol" class="form-select" required>
                            <option value="">Seleccionar rol</option>
                            <?php foreach ($roles as $rol): ?>
                                <option value="<?php echo $rol['id_rol']; ?>">
                                    <?php echo htmlspecialchars($rol['nombre_rol']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="bi bi-save"></i> Guardar Usuario
                </button>
            </form>
        </div>

        <!-- Listado de usuarios -->
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="bi bi-list-ul"></i>
                    Usuarios Registrados
                </h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Fecha Creación</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                    <tr>
                        <td><?php echo $usuario['id_usuario']; ?></td>
                        <td>
                            <i class="bi bi-person-circle"></i>
                            <strong><?php echo htmlspecialchars($usuario['nombre']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                        <td>
                            <span class="badge badge-info">
                                <?php echo htmlspecialchars($usuario['nombre_rol']); ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($usuario['fecha_creacion'])); ?></td>
                        <td>
                            <?php if ($usuario['activo']): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="usuario_editar.php?id=<?php echo $usuario['id_usuario']; ?>" 
                               class="btn btn-primary btn-sm">
                                <i class="bi bi-pencil"></i> Editar
                            </a>
                            <?php if ($usuario['id_usuario'] != $_SESSION['user_id']): ?>
                                <a href="usuario_eliminar.php?id=<?php echo $usuario['id_usuario']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('¿Eliminar este usuario?')">
                                    <i class="bi bi-trash"></i> Eliminar
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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