<?php
require_once '../../config/database.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../login.php');
}

$id_venta = intval($_GET['id'] ?? 0);

if ($id_venta <= 0) {
    redirect('mis-compras.php');
}

$pdo = getDBConnection();

// Obtener información de la venta
$stmt = $pdo->prepare("
    SELECT v.*
    FROM ventas v
    WHERE v.id_venta = ? AND v.id_cliente = ?
");
$stmt->execute([$id_venta, $_SESSION['user_id']]);
$venta = $stmt->fetch();

if (!$venta) {
    redirect('mis-compras.php?error=not_found');
}

// Obtener detalles de la venta
$stmt = $pdo->prepare("
    SELECT dv.*, p.nombre as nombre_producto, p.codigo_barras
    FROM detalles_venta dv
    JOIN productos p ON dv.id_producto = p.id_producto
    WHERE dv.id_venta = ?
");
$stmt->execute([$id_venta]);
$detalles = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Compra - SGIVPOS</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">🛒 Tienda SGIVPOS</div>
            <button class="navbar-hamburger" type="button" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
            <ul class="navbar-menu">
                <li><a href="../../index.php">Inicio</a></li>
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
        <h1 class="dashboard-title">📋 Detalle de Compra</h1>

        <div style="background: white; padding: 30px; border-radius: 8px; margin-bottom: 30px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div>
                    <div style="color: #7f8c8d; font-size: 14px;">Folio</div>
                    <div style="font-size: 24px; font-weight: bold; color: #2c3e50;">
                        <?php echo htmlspecialchars($venta['folio']); ?>
                    </div>
                </div>
                <div>
                    <div style="color: #7f8c8d; font-size: 14px;">Fecha y Hora</div>
                    <div style="font-size: 18px; font-weight: bold;">
                        <?php echo date('d/m/Y H:i', strtotime($venta['fecha_hora'])); ?>
                    </div>
                </div>
                <div>
                    <div style="color: #7f8c8d; font-size: 14px;">Método de Pago</div>
                    <div style="font-size: 18px; font-weight: bold;">
                        <?php 
                        $metodos = [
                            'efectivo' => '💵 Efectivo',
                            'tarjeta' => '💳 Tarjeta',
                            'transferencia' => '📱 Transferencia'
                        ];
                        echo $metodos[$venta['metodo_pago']] ?? $venta['metodo_pago'];
                        ?>
                    </div>
                </div>
                <div>
                    <div style="color: #7f8c8d; font-size: 14px;">Estado</div>
                    <div style="font-size: 18px;">
                        <?php if ($venta['estado'] === 'completada'): ?>
                            <span class="badge badge-success" style="font-size: 16px; padding: 8px 15px;">✓ Completada</span>
                        <?php elseif ($venta['estado'] === 'pendiente'): ?>
                            <span class="badge badge-warning" style="font-size: 16px; padding: 8px 15px;">⏳ Pendiente</span>
                        <?php else: ?>
                            <span class="badge badge-danger" style="font-size: 16px; padding: 8px 15px;">✗ Cancelada</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <hr style="border: none; border-top: 2px solid #ecf0f1; margin: 30px 0;">

            <h2 style="margin-bottom: 20px;">Productos Comprados</h2>

            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background-color: #ecf0f1;">
                        <th style="padding: 12px; text-align: left;">Producto</th>
                        <th style="padding: 12px; text-align: center;">Cantidad</th>
                        <th style="padding: 12px; text-align: right;">Precio Unit.</th>
                        <th style="padding: 12px; text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalles as $detalle): ?>
                    <tr style="border-bottom: 1px solid #ecf0f1;">
                        <td style="padding: 12px;">
                            <strong><?php echo htmlspecialchars($detalle['nombre_producto']); ?></strong>
                            <?php if ($detalle['codigo_barras']): ?>
                                <div style="font-size: 12px; color: #7f8c8d;">
                                    Código: <?php echo htmlspecialchars($detalle['codigo_barras']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px; text-align: center;">
                            <strong><?php echo $detalle['cantidad']; ?></strong>
                        </td>
                        <td style="padding: 12px; text-align: right;">
                            $<?php echo number_format($detalle['precio_unitario'], 2); ?>
                        </td>
                        <td style="padding: 12px; text-align: right; font-weight: bold; color: #27ae60;">
                            $<?php echo number_format($detalle['subtotal'], 2); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="background-color: #2c3e50; color: white;">
                        <td colspan="3" style="padding: 15px; text-align: right; font-size: 18px; font-weight: bold;">
                            TOTAL PAGADO:
                        </td>
                        <td style="padding: 15px; text-align: right; font-size: 24px; font-weight: bold;">
                            $<?php echo number_format($venta['total'], 2); ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="mis-compras.php" class="btn btn-primary">← Volver a Mis Compras</a>
            <a href="../../index.php" class="btn btn-success">Seguir Comprando</a>
        </div>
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
