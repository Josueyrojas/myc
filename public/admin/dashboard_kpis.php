<?php
require_once '../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

$pdo = getDBConnection();

// KPI 1: Ventas del mes actual
$stmt = $pdo->query("
    SELECT COUNT(*) as total_ventas, 
           COALESCE(SUM(total), 0) as total_ingresos
    FROM ventas 
    WHERE MONTH(fecha_hora) = MONTH(CURRENT_DATE())
    AND YEAR(fecha_hora) = YEAR(CURRENT_DATE())
");
$ventas_mes = $stmt->fetch();

// KPI 2: Productos con stock bajo
$stmt = $pdo->query("
    SELECT COUNT(*) as productos_bajo_stock
    FROM productos 
    WHERE stock_actual <= stock_minimo AND activo = TRUE
");
$stock_bajo = $stmt->fetch();

// KPI 3: Productos más vendidos (últimos 30 días)
$stmt = $pdo->query("
    SELECT p.nombre, SUM(dv.cantidad) as total_vendido
    FROM detalles_venta dv
    JOIN productos p ON dv.id_producto = p.id_producto
    JOIN ventas v ON dv.id_venta = v.id_venta
    WHERE v.fecha_hora >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)
    GROUP BY dv.id_producto
    ORDER BY total_vendido DESC
    LIMIT 5
");
$productos_top = $stmt->fetchAll();

// KPI 4: Ventas por mes (últimos 6 meses)
$stmt = $pdo->query("
    SELECT DATE_FORMAT(fecha_hora, '%Y-%m') as mes,
           COUNT(*) as num_ventas,
           SUM(total) as total_mes
    FROM ventas
    WHERE fecha_hora >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(fecha_hora, '%Y-%m')
    ORDER BY mes ASC
");
$ventas_por_mes = $stmt->fetchAll();

// Preparar datos para Chart.js
$meses_labels = [];
$meses_totales = [];
foreach ($ventas_por_mes as $vm) {
    $fecha = DateTime::createFromFormat('Y-m', $vm['mes']);
    $meses_labels[] = $fecha->format('M Y');
    $meses_totales[] = floatval($vm['total_mes']);
}

$productos_nombres = [];
$productos_cantidades = [];
foreach ($productos_top as $pt) {
    $productos_nombres[] = substr($pt['nombre'], 0, 30);
    $productos_cantidades[] = intval($pt['total_vendido']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard KPIs</title>
    <link rel="stylesheet" href="../css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
        <h1 class="dashboard-title">
            <i class="bi bi-graph-up"></i>
            Dashboard de KPIs
        </h1>

        <!-- Métricas principales -->
        <div class="metrics-grid">
            <div class="metric-card success">
                <div class="metric-label">Ventas del Mes</div>
                <div class="metric-value"><?php echo $ventas_mes['total_ventas']; ?></div>
                <div class="metric-description">
                    Total: $<?php echo number_format($ventas_mes['total_ingresos'], 2); ?>
                </div>
            </div>

            <div class="metric-card <?php echo $stock_bajo['productos_bajo_stock'] > 0 ? 'warning' : ''; ?>">
                <div class="metric-label">Stock Bajo</div>
                <div class="metric-value"><?php echo $stock_bajo['productos_bajo_stock']; ?></div>
                <div class="metric-description">Productos requieren reabastecimiento</div>
            </div>

            <div class="metric-card">
                <div class="metric-label">Promedio de Venta</div>
                <div class="metric-value">
                    $<?php echo $ventas_mes['total_ventas'] > 0 ? 
                        number_format($ventas_mes['total_ingresos'] / $ventas_mes['total_ventas'], 2) : 
                        '0.00'; ?>
                </div>
                <div class="metric-description">Por ticket</div>
            </div>
        </div>

        <!-- Gráficas -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px; margin-top: 30px;">
            
            <!-- Gráfica 1: Ventas por Mes -->
            <div class="form-container">
                <h2 style="margin-bottom: 20px;">
                    <i class="bi bi-graph-up-arrow"></i>
                    Ventas por Mes (Últimos 6 meses)
                </h2>
                <canvas id="chartVentasMes"></canvas>
            </div>

            <!-- Gráfica 2: Productos Más Vendidos -->
            <div class="form-container">
                <h2 style="margin-bottom: 20px;">
                    <i class="bi bi-trophy"></i>
                    Top 5 Productos Más Vendidos
                </h2>
                <canvas id="chartProductosTop"></canvas>
            </div>
        </div>

        <!-- Botones de reportes -->
        <div class="form-container" style="margin-top: 30px;">
            <h2 style="margin-bottom: 20px;">
                <i class="bi bi-file-earmark-pdf"></i>
                Generar Reportes PDF
            </h2>
            
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="generar_reporte_inventario_pdf.php" class="btn btn-danger" target="_blank">
                    <i class="bi bi-file-pdf"></i> Reporte de Inventario
                </a>
                
                <a href="reportes.php" class="btn btn-primary">
                    <i class="bi bi-bar-chart-line"></i> Ver Reportes de Ventas
                </a>
            </div>
        </div>
    </div>

    <script>
        // Gráfica 1: Ventas por Mes (Línea)
        const ctxVentas = document.getElementById('chartVentasMes').getContext('2d');
        new Chart(ctxVentas, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($meses_labels); ?>,
                datasets: [{
                    label: 'Ventas ($)',
                    data: <?php echo json_encode($meses_totales); ?>,
                    borderColor: 'rgb(102, 126, 234)',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Gráfica 2: Productos Más Vendidos (Barra)
        const ctxProductos = document.getElementById('chartProductosTop').getContext('2d');
        new Chart(ctxProductos, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($productos_nombres); ?>,
                datasets: [{
                    label: 'Unidades Vendidas',
                    data: <?php echo json_encode($productos_cantidades); ?>,
                    backgroundColor: [
                        'rgba(39, 174, 96, 0.8)',
                        'rgba(52, 152, 219, 0.8)',
                        'rgba(155, 89, 182, 0.8)',
                        'rgba(241, 196, 15, 0.8)',
                        'rgba(230, 126, 34, 0.8)'
                    ],
                    borderColor: [
                        'rgb(39, 174, 96)',
                        'rgb(52, 152, 219)',
                        'rgb(155, 89, 182)',
                        'rgb(241, 196, 15)',
                        'rgb(230, 126, 34)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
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