<?php
require_once '../../config/database.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

if (isCliente()) {
    redirect('../tienda/index.php');
}

$pdo = getDBConnection();

// Obtener métricas
$stmt = $pdo->query("SELECT COUNT(*) as total FROM productos WHERE activo = TRUE");
$total_productos = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(total) as total_ventas FROM ventas WHERE DATE(fecha_hora) = CURDATE()");
$ventas_hoy = $stmt->fetch()['total_ventas'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(*) as total FROM productos WHERE stock_actual < stock_minimo AND activo = TRUE");
$productos_bajo_stock = $stmt->fetch()['total'];

// Productos más vendidos
$stmt = $pdo->query("
    SELECT p.nombre, SUM(dv.cantidad) as total_vendido
    FROM detalles_venta dv
    JOIN productos p ON dv.id_producto = p.id_producto
    GROUP BY p.id_producto
    ORDER BY total_vendido DESC
    LIMIT 5
");
$productos_mas_vendidos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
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
        <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li><a href="dashboard_kpis.php"><i class="bi bi-graph-up-arrow"></i> KPIs</a></li>
        <li><a href="producto/productos.php"><i class="bi bi-box-seam"></i> Productos</a></li>
        <li><a href="categoria/categorias.php"><i class="bi bi-tags"></i> Categorías</a></li>
        <li><a href="proveedor/proveedores.php"><i class="bi bi-truck"></i> Proveedores</a></li>
        <li><a href="ventas.php"><i class="bi bi-cart-check"></i> POS</a></li>
        <li><a href="reportes.php"><i class="bi bi-file-earmark-bar-graph"></i> Reportes</a></li>
        <?php if (isAdmin()): ?>
        <li><a href="usuario/usuarios.php" <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'class="active"' : ''; ?>><i class="bi bi-people"></i> Usuarios</a></li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-user">
        <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
        <span><?php echo $_SESSION['user_name']; ?></span>
        <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Salir</a>
    </div>
</nav>

<main class="main-content">
    <div class="container">
        <h1 class="dashboard-title">Dashboard - Panel de Control</h1>

        <!-- Métricas principales -->
        <div class="metrics-grid">
            <div class="metric-card success">
                <div class="metric-label">Ventas del Día</div>
                <div class="metric-value">$<?php echo number_format($ventas_hoy, 2); ?></div>
                <div class="metric-description">Total de hoy</div>
            </div>

            <div class="metric-card">
                <div class="metric-label">Productos en Stock</div>
                <div class="metric-value"><?php echo $total_productos; ?></div>
                <div class="metric-description">Total de productos</div>
            </div>

            <div class="metric-card warning">
                <div class="metric-label">Stock Bajo</div>
                <div class="metric-value"><?php echo $productos_bajo_stock; ?></div>
                <div class="metric-description">Requieren reorden</div>
            </div>

            <div class="metric-card success">
                <div class="metric-label">Rol</div>
                <div class="metric-value" style="font-size: 20px;"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                <div class="metric-description">Tu nivel de acceso</div>
            </div>
        </div>

        <!-- Productos más vendidos -->
        <?php if (!empty($productos_mas_vendidos)): ?>
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">Top 5 Productos Más Vendidos</h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Unidades Vendidas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos_mas_vendidos as $producto): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                        <td><strong><?php echo $producto['total_vendido']; ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <div style="margin-top: 30px; padding: 20px; background-color: white; border-radius: 8px;">
            <h3>Enlaces Rápidos</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
                <a href="producto/productos.php" class="btn btn-primary">Gestionar Productos</a>
                <a href="ventas.php" class="btn btn-success">Realizar Venta</a>
                <a href="reportes.php" class="btn btn-warning">Ver Reportes</a>
                <a href="proveedor/proveedores.php" class="btn btn-primary">Proveedores</a>
            </div>
        </div>
    </div>
</body>
</html>
