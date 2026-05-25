<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../index.php');
}

$pdo = getDBConnection();

// Obtener proveedores
$stmt = $pdo->query("
    SELECT p.*, 
           COUNT(DISTINCT pr.id_producto) as total_productos
    FROM proveedores p
    LEFT JOIN productos pr ON p.id_proveedor = pr.id_proveedor
    GROUP BY p.id_proveedor
    ORDER BY p.nombre ASC
");
$proveedores = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proveedores</title>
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
        <h1 class="dashboard-title">🏢 Gestión de Proveedores</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php 
                if ($_GET['success'] === 'added') echo '✓ Proveedor agregado exitosamente';
                elseif ($_GET['success'] === 'updated') echo '✓ Proveedor actualizado exitosamente';
                elseif ($_GET['success'] === 'deleted') echo '✓ Proveedor eliminado exitosamente';
                ?>
            </div>
        <?php endif; ?>

        <!-- Formulario para agregar proveedor -->
        <div class="form-container">
            <h2 style="margin-bottom: 20px; color: #2c3e50;">➕ Agregar Nuevo Proveedor</h2>
            
            <form action="proveedor_agregar.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nombre del Proveedor *</label>
                        <input type="text" name="nombre" class="form-input" 
                               placeholder="Ej: Distribuidora del Norte S.A." required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nombre de Contacto</label>
                        <input type="text" name="contacto" class="form-input" 
                               placeholder="Ej: Juan Pérez">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" name="telefono" class="form-input" 
                               placeholder="33-1234-5678">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="email" class="form-input" 
                               placeholder="proveedor@ejemplo.com">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Dirección</label>
                    <input type="text" name="direccion" class="form-input" 
                           placeholder="Calle, Número, Colonia, Ciudad">
                </div>

                <button type="submit" class="btn btn-success">Guardar Proveedor</button>
            </form>
        </div>

        <!-- Listado de proveedores -->
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">📋 Proveedores Registrados</h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Contacto</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proveedores as $prov): ?>
                    <tr>
                        <td>#<?php echo $prov['id_proveedor']; ?></td>
                        <td><strong><?php echo htmlspecialchars($prov['nombre']); ?></strong></td>
                        <td><?php echo htmlspecialchars($prov['contacto'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($prov['telefono'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($prov['email'] ?? 'N/A'); ?></td>
                        <td><?php echo $prov['total_productos']; ?> productos</td>
                        <td>
                            <?php if ($prov['activo']): ?>
                                <span class="badge badge-success">Activo</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="proveedor_editar.php?id=<?php echo $prov['id_proveedor']; ?>" 
                               class="btn btn-primary btn-sm">Editar</a>
                            <?php if ($prov['total_productos'] == 0): ?>
                                <a href="proveedor_eliminar.php?id=<?php echo $prov['id_proveedor']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('¿Seguro que deseas eliminar este proveedor?')">Eliminar</a>
                            <?php else: ?>
                                <button class="btn btn-danger btn-sm" disabled 
                                        title="No se puede eliminar: tiene productos asociados">
                                    Eliminar
                                </button>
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
