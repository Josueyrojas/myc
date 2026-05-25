<?php
require_once '../../config/database.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../index.php');
}

$pdo = getDBConnection();

// Obtener items del carrito
$stmt = $pdo->prepare("
    SELECT c.*, p.nombre, p.precio_venta, p.stock_actual,
           (c.cantidad * p.precio_venta) as subtotal
    FROM carrito c
    JOIN productos p ON c.id_producto = p.id_producto
    WHERE c.id_usuario = ?
    ORDER BY c.fecha_agregado DESC
");
$stmt->execute([$_SESSION['user_id']]);
$items_carrito = $stmt->fetchAll();

// Calcular total
$total = 0;
foreach ($items_carrito as $item) {
    $total += $item['subtotal'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito - SGIVPOS</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">🛒 Tienda SGIVPOS</div>
            <button class="navbar-hamburger" type="button" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
            <ul class="navbar-menu">
                <li><a href="index.php">Productos</a></li>
                <li><a href="carrito.php" class="active">Carrito (<?php echo count($items_carrito); ?>)</a></li>
                <li><a href="mis-compras.php">Mis Compras</a></li>
            </ul>
            <div class="navbar-user">
                <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                <span><?php echo $_SESSION['user_name']; ?></span>
                <a href="../logout.php" style="margin-left: 15px; color: #ecf0f1;">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1 class="dashboard-title">🛒 Mi Carrito de Compras</h1>

        <?php if (isset($_GET['success']) && $_GET['success'] === 'added'): ?>
            <div class="alert alert-success">✓ Producto agregado al carrito</div>
        <?php endif; ?>

        <?php if (empty($items_carrito)): ?>
            <div class="alert alert-info">
                Tu carrito está vacío. <a href="index.php">Ver productos</a>
            </div>
        <?php else: ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio Unitario</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_carrito as $item): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($item['nombre']); ?></strong></td>
                        <td>$<?php echo number_format($item['precio_venta'], 2); ?></td>
                        <td>
                            <form method="POST" action="actualizar_cantidad.php" style="display: inline-flex; gap: 5px;">
                                <input type="hidden" name="id_carrito" value="<?php echo $item['id_carrito']; ?>">
                                <input type="number" name="cantidad" value="<?php echo $item['cantidad']; ?>" 
                                       min="1" max="<?php echo $item['stock_actual']; ?>"
                                       style="width: 70px; padding: 5px;">
                                <button type="submit" class="btn btn-primary btn-sm">Actualizar</button>
                            </form>
                        </td>
                        <td><strong>$<?php echo number_format($item['subtotal'], 2); ?></strong></td>
                        <td>
                            <a href="eliminar_carrito.php?id=<?php echo $item['id_carrito']; ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('¿Eliminar este producto?')">
                                Eliminar
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr style="background-color: #ecf0f1; font-weight: bold; font-size: 18px;">
                        <td colspan="3" style="text-align: right;">TOTAL:</td>
                        <td colspan="2" style="color: #27ae60;">$<?php echo number_format($total, 2); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 30px; display: flex; gap: 15px; justify-content: flex-end;">
            <a href="index.php" class="btn btn-warning">Seguir Comprando</a>
            <a href="checkout.php" class="btn btn-success" style="font-size: 18px; padding: 15px 30px;">
                Proceder al Pago
            </a>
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
