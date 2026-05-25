<?php
require_once '../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

$pdo = getDBConnection();

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

// Métricas del período
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_ventas,
        SUM(total) as ingresos_totales,
        AVG(total) as ticket_promedio
    FROM ventas
    WHERE DATE(fecha_hora) BETWEEN ? AND ?
    AND estado = 'completada'
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$metricas = $stmt->fetch();

// Ventas por día
$stmt = $pdo->prepare("
    SELECT 
        DATE(fecha_hora) as fecha,
        COUNT(*) as num_ventas,
        SUM(total) as total_dia
    FROM ventas
    WHERE DATE(fecha_hora) BETWEEN ? AND ?
    AND estado = 'completada'
    GROUP BY DATE(fecha_hora)
    ORDER BY fecha DESC
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$ventas_por_dia = $stmt->fetchAll();

// Productos más vendidos
$stmt = $pdo->prepare("
    SELECT 
        p.nombre,
        SUM(dv.cantidad) as total_vendido,
        SUM(dv.subtotal) as ingresos
    FROM detalles_venta dv
    JOIN productos p ON dv.id_producto = p.id_producto
    JOIN ventas v ON dv.id_venta = v.id_venta
    WHERE DATE(v.fecha_hora) BETWEEN ? AND ?
    AND v.estado = 'completada'
    GROUP BY p.id_producto
    ORDER BY total_vendido DESC
    LIMIT 10
");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$top_productos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes</title>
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
        <h1 class="dashboard-title">📊 Reportes y Análisis</h1>

        <!-- Filtros -->
        <div class="form-container">
            <form method="GET" action="reportes.php">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-input" 
                               value="<?php echo $fecha_inicio; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha Fin</label>
                        <input type="date" name="fecha_fin" class="form-input" 
                               value="<?php echo $fecha_fin; ?>">
                    </div>
                    <div class="form-group" style="display: flex; align-items: flex-end; gap: 8px;">
                        <button type="submit" class="btn btn-primary">Generar Reporte</button>
                        <a href="generar_reporte_ventas_pdf.php?fecha_inicio=<?php echo $fecha_inicio; ?>&fecha_fin=<?php echo $fecha_fin; ?>" 
                           class="btn btn-danger" target="_blank" title="Descargar PDF de Ventas">
                            <i class="bi bi-file-pdf"></i> Ventas PDF
                        </a>
                        <a href="generar_reporte_inventario_pdf.php" 
                           class="btn btn-warning" target="_blank" title="Descargar PDF de Inventario">
                            <i class="bi bi-file-pdf"></i> Inventario PDF
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Métricas -->
        <div class="metrics-grid">
            <div class="metric-card success">
                <div class="metric-label">Ingresos Totales</div>
                <div class="metric-value">$<?php echo number_format($metricas['ingresos_totales'] ?? 0, 2); ?></div>
                <div class="metric-description">Del período seleccionado</div>
            </div>

            <div class="metric-card">
                <div class="metric-label">Total de Ventas</div>
                <div class="metric-value"><?php echo $metricas['total_ventas'] ?? 0; ?></div>
                <div class="metric-description">Transacciones</div>
            </div>

            <div class="metric-card">
                <div class="metric-label">Ticket Promedio</div>
                <div class="metric-value">$<?php echo number_format($metricas['ticket_promedio'] ?? 0, 2); ?></div>
                <div class="metric-description">Por venta</div>
            </div>
        </div>

        <!-- Top 10 Productos -->
        <?php if (!empty($top_productos)): ?>
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">Top 10 Productos Más Vendidos</h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Producto</th>
                        <th>Unidades Vendidas</th>
                        <th>Ingresos Generados</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $pos = 1; foreach ($top_productos as $prod): ?>
                    <tr>
                        <td><strong><?php echo $pos++; ?></strong></td>
                        <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                        <td><?php echo $prod['total_vendido']; ?></td>
                        <td style="color: #27ae60; font-weight: bold;">
                            $<?php echo number_format($prod['ingresos'], 2); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Ventas por Día -->
        <?php if (!empty($ventas_por_dia)): ?>
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">Ventas por Día</h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Número de Ventas</th>
                        <th>Total del Día</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas_por_dia as $venta): ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($venta['fecha'])); ?></td>
                        <td><?php echo $venta['num_ventas']; ?></td>
                        <td style="font-weight: bold; color: #27ae60;">
                            $<?php echo number_format($venta['total_dia'], 2); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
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
