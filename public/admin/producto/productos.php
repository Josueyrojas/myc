<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../../index.php');
}

$pdo = getDBConnection();

// Obtener productos
$stmt = $pdo->query("
    SELECT p.*, c.nombre as nombre_categoria, pr.nombre as nombre_proveedor
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
    LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
    ORDER BY p.fecha_creacion DESC
");
$productos = $stmt->fetchAll();

// Obtener categorías y proveedores para el formulario
$categorias = $pdo->query("SELECT * FROM categorias WHERE activo = TRUE ORDER BY nombre")->fetchAll();
$proveedores = $pdo->query("SELECT * FROM proveedores WHERE activo = TRUE ORDER BY nombre")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos</title>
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
        <h1 class="dashboard-title">Gestión de Productos</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php 
                if ($_GET['success'] === 'added') echo '✓ Producto agregado exitosamente';
                elseif ($_GET['success'] === 'updated') echo '✓ Producto actualizado exitosamente';
                elseif ($_GET['success'] === 'deleted') echo '✓ Producto eliminado exitosamente';
                ?>
            </div>
        <?php endif; ?>

        <!-- Formulario para agregar producto -->
        <div class="form-container">
            <h2 style="margin-bottom: 20px; color: #2c3e50;">➕ Agregar Nuevo Producto</h2>
            
            <form action="producto_agregar.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Código de Barras</label>
                        <input type="text" name="codigo_barras" class="form-input" placeholder="7501234567890">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nombre del Producto *</label>
                        <input type="text" name="nombre" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Categoría *</label>
                        <select name="id_categoria" class="form-select" required>
                            <option value="">Seleccionar</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id_categoria']; ?>">
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Precio de Compra *</label>
                        <input type="number" name="precio_compra" class="form-input" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Precio de Venta *</label>
                        <input type="number" name="precio_venta" class="form-input" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Stock Inicial *</label>
                        <input type="number" name="stock_actual" class="form-input" value="0" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Stock Mínimo *</label>
                        <input type="number" name="stock_minimo" class="form-input" value="5" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Proveedor</label>
                    <select name="id_proveedor" class="form-select">
                        <option value="">Sin proveedor</option>
                        <?php foreach ($proveedores as $prov): ?>
                            <option value="<?php echo $prov['id_proveedor']; ?>">
                                <?php echo htmlspecialchars($prov['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <input type="text" name="descripcion" class="form-input">
                </div>

                <button type="submit" class="btn btn-success">Guardar Producto</button>
            </form>
        </div>

        <!-- Listado de productos -->
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">📦 Productos Registrados</h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>P. Compra</th>
                        <th>P. Venta</th>
                        <th>Stock</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $prod): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($prod['codigo_barras'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($prod['nombre_categoria'] ?? 'Sin cat.'); ?></td>
                        <td>$<?php echo number_format($prod['precio_compra'], 2); ?></td>
                        <td>$<?php echo number_format($prod['precio_venta'], 2); ?></td>
                        <td><?php echo $prod['stock_actual']; ?></td>
                        <td>
                            <?php if ($prod['stock_actual'] < $prod['stock_minimo']): ?>
                                <span class="badge badge-danger">Bajo</span>
                            <?php else: ?>
                                <span class="badge badge-success">OK</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="producto_editar.php?id=<?php echo $prod['id_producto']; ?>" 
                               class="btn btn-primary btn-sm">Editar</a>
                            <a href="producto_eliminar.php?id=<?php echo $prod['id_producto']; ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('¿Seguro que deseas eliminar este producto?')">Eliminar</a>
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
