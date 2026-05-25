<?php
require_once '../../config/database.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../index.php');
}

$pdo = getDBConnection();

// Obtener compras del cliente
$stmt = $pdo->prepare("
    SELECT v.*, COUNT(dv.id_detalle) as items_count
    FROM ventas v
    LEFT JOIN detalles_venta dv ON v.id_venta = dv.id_venta
    WHERE v.id_cliente = ?
    GROUP BY v.id_venta
    ORDER BY v.fecha_hora DESC
");
$stmt->execute([$_SESSION['user_id']]);
$compras = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Compras - SGIVPOS</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">🛒 Tienda SGIVPOS</div>
            <button class="navbar-hamburger" type="button" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
            <ul class="navbar-menu">
                <li><a href="index.php">Productos</a></li>
                <li><a href="carrito.php">Carrito</a></li>
                <li><a href="mis-compras.php" class="active">Mis Compras</a></li>
            </ul>
            <div class="navbar-user">
                <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                <span><?php echo $_SESSION['user_name']; ?></span>
                <a href="../logout.php" style="margin-left: 15px; color: #ecf0f1;">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1 class="dashboard-title">📦 Mis Compras</h1>

        <?php if (isset($_GET['success']) && $_GET['success'] === 'purchase'): ?>
            <div class="alert alert-success">
                ✓ ¡Compra realizada exitosamente! 
                Folio: <strong><?php echo htmlspecialchars($_GET['folio'] ?? ''); ?></strong>
            </div>
        <?php endif; ?>

        <?php if (empty($compras)): ?>
            <div class="alert alert-info">
                Aún no has realizado ninguna compra. <a href="index.php">Ver productos</a>
            </div>
        <?php else: ?>

        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">Historial de Compras</h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Fecha</th>
                        <th>Productos</th>
                        <th>Total</th>
                        <th>Método de Pago</th>
                        <th>Estado</th>
                        <th>Detalles</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($compras as $compra): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($compra['folio']); ?></strong></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($compra['fecha_hora'])); ?></td>
                        <td><?php echo $compra['items_count']; ?> productos</td>
                        <td style="color: #27ae60; font-weight: bold;">
                            $<?php echo number_format($compra['total'], 2); ?>
                        </td>
                        <td><?php echo ucfirst($compra['metodo_pago']); ?></td>
                        <td>
                            <?php if ($compra['estado'] === 'completada'): ?>
                                <span class="badge badge-success">Completada</span>
                            <?php elseif ($compra['estado'] === 'pendiente'): ?>
                                <span class="badge badge-warning">Pendiente</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Cancelada</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="detalle-compra.php?id=<?php echo $compra['id_venta']; ?>" 
                               class="btn btn-primary btn-sm">
                                Ver Detalle
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Resumen estadístico -->
        <?php
        $total_gastado = array_sum(array_column($compras, 'total'));
        $total_compras = count($compras);
        ?>
        <div style="margin-top: 30px;">
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-label">Total de Compras</div>
                    <div class="metric-value"><?php echo $total_compras; ?></div>
                    <div class="metric-description">Pedidos realizados</div>
                </div>

                <div class="metric-card success">
                    <div class="metric-label">Total Gastado</div>
                    <div class="metric-value">$<?php echo number_format($total_gastado, 2); ?></div>
                    <div class="metric-description">En todas tus compras</div>
                </div>

                <div class="metric-card">
                    <div class="metric-label">Ticket Promedio</div>
                    <div class="metric-value">
                        $<?php echo number_format($total_compras > 0 ? $total_gastado / $total_compras : 0, 2); ?>
                    </div>
                    <div class="metric-description">Por compra</div>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.navbar-hamburger');
    const menu = document.querySelector('.navbar-menu');
    if (hamburger && menu) {
        hamburger.addEventListener('click', function() {
            menu.classList.toggle('open');
        });
    }
});
</script>
</body>
</html>
