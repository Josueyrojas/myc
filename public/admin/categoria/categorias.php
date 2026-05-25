<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

$pdo = getDBConnection();

// Obtener categorías con conteo de productos
$stmt = $pdo->query("
    SELECT c.*, COUNT(p.id_producto) as total_productos
    FROM categorias c
    LEFT JOIN productos p ON c.id_categoria = p.id_categoria AND p.activo = TRUE
    GROUP BY c.id_categoria
    ORDER BY c.nombre ASC
");
$categorias = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Categorías</title>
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
        <h1 class="dashboard-title">
            <i class="bi bi-tags"></i>
            Gestión de Categorías
        </h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i>
                <?php 
                if ($_GET['success'] === 'added') echo 'Categoría agregada exitosamente';
                elseif ($_GET['success'] === 'updated') echo 'Categoría actualizada exitosamente';
                elseif ($_GET['success'] === 'deleted') echo 'Categoría eliminada exitosamente';
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i>
                <?php 
                if ($_GET['error'] === 'has_products') echo 'No se puede eliminar: la categoría tiene productos asociados';
                else echo 'Error al procesar la solicitud';
                ?>
            </div>
        <?php endif; ?>

        <!-- Formulario para agregar categoría -->
        <div class="form-container">
            <h2 style="margin-bottom: 20px;">
                <i class="bi bi-plus-circle"></i>
                Agregar Nueva Categoría
            </h2>
            
            <form action="categoria_agregar.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-tag"></i> Nombre de la Categoría *
                        </label>
                        <input type="text" name="nombre" class="form-input" 
                               placeholder="Ej: Mangueras Hidráulicas" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-text-paragraph"></i> Descripción
                        </label>
                        <input type="text" name="descripcion" class="form-input" 
                               placeholder="Descripción breve de la categoría">
                    </div>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="bi bi-save"></i> Guardar Categoría
                </button>
            </form>
        </div>

        <!-- Listado de categorías -->
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="bi bi-list-ul"></i>
                    Categorías Registradas
                </h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $cat): ?>
                    <tr>
                        <td><?php echo $cat['id_categoria']; ?></td>
                        <td>
                            <i class="bi bi-tag-fill" style="color: #667eea;"></i>
                            <strong><?php echo htmlspecialchars($cat['nombre']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($cat['descripcion'] ?? 'Sin descripción'); ?></td>
                        <td>
                            <span class="badge badge-info">
                                <i class="bi bi-box-seam"></i>
                                <?php echo $cat['total_productos']; ?> productos
                            </span>
                        </td>
                        <td>
                            <?php if ($cat['activo']): ?>
                                <span class="badge badge-success">
                                    <i class="bi bi-check-circle"></i> Activa
                                </span>
                            <?php else: ?>
                                <span class="badge badge-danger">
                                    <i class="bi bi-x-circle"></i> Inactiva
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="categoria_editar.php?id=<?php echo $cat['id_categoria']; ?>" 
                               class="btn btn-primary btn-sm">
                                <i class="bi bi-pencil"></i> Editar
                            </a>
                            <?php if ($cat['total_productos'] == 0): ?>
                                <a href="categoria_eliminar.php?id=<?php echo $cat['id_categoria']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('¿Eliminar esta categoría?')">
                                    <i class="bi bi-trash"></i> Eliminar
                                </a>
                            <?php else: ?>
                                <button class="btn btn-danger btn-sm" disabled 
                                        title="No se puede eliminar: tiene productos asociados">
                                    <i class="bi bi-trash"></i> Eliminar
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Estadísticas -->
        <div class="metrics-grid" style="margin-top: 30px;">
            <div class="metric-card">
                <div class="metric-label">Total de Categorías</div>
                <div class="metric-value"><?php echo count($categorias); ?></div>
                <div class="metric-description">Categorías registradas</div>
            </div>

            <div class="metric-card success">
                <div class="metric-label">Categorías Activas</div>
                <div class="metric-value">
                    <?php echo count(array_filter($categorias, fn($c) => $c['activo'])); ?>
                </div>
                <div class="metric-description">Con productos disponibles</div>
            </div>

            <div class="metric-card">
                <div class="metric-label">Total de Productos</div>
                <div class="metric-value">
                    <?php echo array_sum(array_column($categorias, 'total_productos')); ?>
                </div>
                <div class="metric-description">En todas las categorías</div>
            </div>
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