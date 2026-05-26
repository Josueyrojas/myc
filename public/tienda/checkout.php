<?php
require_once '../../config/database.php';
require_once '../../includes/email_helper.php';
require_once '../../includes/stock_alert.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../index.php');
}

$pdo = getDBConnection();

// Verificar que hay items en el carrito
$stmt = $pdo->prepare("
    SELECT c.*, p.nombre, p.precio_venta, p.stock_actual,
           (c.cantidad * p.precio_venta) as subtotal
    FROM carrito c
    JOIN productos p ON c.id_producto = p.id_producto
    WHERE c.id_usuario = ?
");
$stmt->execute([$_SESSION['user_id']]);
$items_carrito = $stmt->fetchAll();

if (empty($items_carrito)) {
    redirect('carrito.php');
}

// Calcular total
$total = 0;
foreach ($items_carrito as $item) {
    $total += $item['subtotal'];
}

// Procesar compra si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metodo_pago = sanitize($_POST['metodo_pago'] ?? '');

    if (!in_array($metodo_pago, ['efectivo', 'tarjeta', 'transferencia', 'paypal'])) {
        $error = "Método de pago inválido";
    } elseif ($metodo_pago === 'paypal') {
        // Flujo especial para PayPal
        try {
            require_once '../../config/paypal.php';
            require_once '../../includes/PayPalPaymentHandler.php';
            
            $pdo->beginTransaction();
            
            // Crear registro de orden PayPal
            $stmt = $pdo->prepare("INSERT INTO ordenes_paypal (id_usuario, monto_total, estado, fecha_creacion) VALUES (?, ?, 'pendiente', NOW())");
            $stmt->execute([$_SESSION['user_id'], $total]);
            $paypalOrderId = $pdo->lastInsertId();
            
            // Insertar items de la orden
            foreach ($items_carrito as $item) {
                $stmt = $pdo->prepare("INSERT INTO orden_items_paypal (id_orden, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $paypalOrderId,
                    $item['id_producto'],
                    $item['cantidad'],
                    $item['precio_venta'],
                    $item['subtotal']
                ]);
            }
            
            $pdo->commit();
            
            // Crear orden en PayPal
            $paypal = new PayPalPaymentHandler();
            $resultado = $paypal->crearOrden([
                'amount' => $total,
                'description' => 'Compra en MyC El Puente',
                'order_id' => $paypalOrderId,
                'customer_email' => $_SESSION['user_email']
            ]);
            
            if ($resultado['success']) {
                $_SESSION['paypal_order_id'] = $paypalOrderId;
                header('Location: ' . $resultado['approve_url']);
                exit;
            } else {
                $pdo->rollBack();
                $error = $resultado['error'] ?? 'Error al procesar pago con PayPal';
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("[checkout] Error PayPal: " . $e->getMessage());
            $error = "Error al procesar el pago con PayPal";
        }
    } else {
        try {
            $pdo->beginTransaction();

            // Generar folio único
            $folio = 'VTA-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);

            // Crear venta
            $stmt = $pdo->prepare("
                INSERT INTO ventas (folio, total, id_cliente, metodo_pago, estado)
                VALUES (?, ?, ?, ?, 'completada')
            ");
            $stmt->execute([$folio, $total, $_SESSION['user_id'], $metodo_pago]);
            $id_venta = $pdo->lastInsertId();

            // Insertar detalles y actualizar stock
            $productos_afectados = [];
            foreach ($items_carrito as $item) {
                // Detalle de venta
                $stmt = $pdo->prepare("
                    INSERT INTO detalles_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $id_venta,
                    $item['id_producto'],
                    $item['cantidad'],
                    $item['precio_venta'],
                    $item['subtotal']
                ]);

                // Actualizar stock
                $stmt = $pdo->prepare("
                    UPDATE productos
                    SET stock_actual = stock_actual - ?
                    WHERE id_producto = ?
                ");
                $stmt->execute([$item['cantidad'], $item['id_producto']]);

                // Registrar movimiento de inventario
                $stmt = $pdo->prepare("
                    INSERT INTO movimientos_inventario (id_producto, tipo, cantidad, id_usuario, observaciones)
                    VALUES (?, 'salida', ?, ?, ?)
                ");
                $stmt->execute([
                    $item['id_producto'],
                    $item['cantidad'],
                    $_SESSION['user_id'],
                    'Venta online - Folio: ' . $folio
                ]);

                $productos_afectados[] = $item['id_producto'];
            }

            // Vaciar carrito
            $stmt = $pdo->prepare("DELETE FROM carrito WHERE id_usuario = ?");
            $stmt->execute([$_SESSION['user_id']]);

            $pdo->commit();

            // ===========================================================
            // CORREO DE CONFIRMACIÓN DE COMPRA (Sprint 6 - PHPMailer)
            // ===========================================================
            try {
                $cliente_email  = $_SESSION['user_email'] ?? '';
                $cliente_nombre = $_SESSION['user_name']  ?? 'Cliente';

                if (filter_var($cliente_email, FILTER_VALIDATE_EMAIL)) {
                    $filasProductos = '';
                    foreach ($items_carrito as $it) {
                        $filasProductos .= '
                            <tr>
                                <td style="padding:10px;border-bottom:1px solid #ecf0f1;">' . htmlspecialchars($it['nombre']) . '</td>
                                <td style="padding:10px;border-bottom:1px solid #ecf0f1;text-align:center;">' . (int)$it['cantidad'] . '</td>
                                <td style="padding:10px;border-bottom:1px solid #ecf0f1;text-align:right;">$' . number_format($it['precio_venta'], 2) . '</td>
                                <td style="padding:10px;border-bottom:1px solid #ecf0f1;text-align:right;"><strong>$' . number_format($it['subtotal'], 2) . '</strong></td>
                            </tr>';
                    }

                    $metodoPagoLabel = ['efectivo'=>'Efectivo', 'tarjeta'=>'Tarjeta', 'transferencia'=>'Transferencia', 'paypal'=>'PayPal'];

                    $contenido = '
                        <h2 style="color:#27ae60;margin-top:0;font-size:24px;">&iexcl;Compra confirmada! &#9989;</h2>
                        <p>Hola <strong>' . htmlspecialchars($cliente_nombre) . '</strong>, gracias por tu compra en MyC El Puente.</p>

                        <div style="background:#f8f9fa;padding:18px 22px;margin:25px 0;border-radius:8px;">
                            <p style="margin:6px 0;"><strong>&#128203; Folio:</strong> ' . htmlspecialchars($folio) . '</p>
                            <p style="margin:6px 0;"><strong>&#128197; Fecha:</strong> ' . date('d/m/Y H:i') . '</p>
                            <p style="margin:6px 0;"><strong>&#128179; M&eacute;todo de pago:</strong> ' . ($metodoPagoLabel[$metodo_pago] ?? $metodo_pago) . '</p>
                        </div>

                        <h3 style="color:#2c3e50;font-size:17px;">&#128722; Detalle de tu compra</h3>
                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;margin:15px 0;">
                            <thead>
                                <tr style="background:#2c3e50;color:#ffffff;">
                                    <th style="padding:12px;text-align:left;">Producto</th>
                                    <th style="padding:12px;text-align:center;">Cant.</th>
                                    <th style="padding:12px;text-align:right;">P.U.</th>
                                    <th style="padding:12px;text-align:right;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>' . $filasProductos . '</tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" style="padding:15px;text-align:right;font-size:17px;"><strong>TOTAL:</strong></td>
                                    <td style="padding:15px;text-align:right;font-size:22px;color:#27ae60;"><strong>$' . number_format($total, 2) . '</strong></td>
                                </tr>
                            </tfoot>
                        </table>

                        <div style="background:#e8f5e9;border-left:4px solid #27ae60;padding:15px 18px;margin:25px 0;border-radius:6px;">
                            <p style="margin:0;"><strong>&#128230; Pr&oacute;ximos pasos:</strong> Te contactaremos para coordinar la entrega o puedes recoger tu pedido en nuestra sucursal.</p>
                        </div>

                        <p style="color:#7f8c8d;font-size:13px;text-align:center;margin-top:30px;">
                            Conserva este correo como comprobante de tu compra.
                        </p>
                    ';

                    $emailHelper = new EmailHelper();
                    $emailHelper->enviar(
                        $cliente_email,
                        '🧾 Confirmación de tu compra ' . $folio,
                        EmailHelper::plantillaBase('Confirmación de compra', $contenido)
                    );
                }
            } catch (Exception $e) {
                error_log('[checkout] correo confirmacion fallo: ' . $e->getMessage());
            }

            // ===========================================================
            // ALERTA DE STOCK BAJO A ADMINS (Sprint 6 - PHPMailer)
            // ===========================================================
            foreach ($productos_afectados as $pid) {
                verificarStockBajo($pdo, $pid);
            }

            redirect('mis-compras.php?success=purchase&folio=' . $folio);

        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Error en checkout: " . $e->getMessage());
            $error = "Error al procesar la compra. Intenta nuevamente.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Compra - SGIVPOS</title>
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
        <h1 class="dashboard-title">💳 Finalizar Compra</h1>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
            <!-- Resumen de compra -->
            <div>
                <div class="table-container">
                    <div class="table-header">
                        <h2 class="table-title">Resumen de Compra</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th>Precio</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items_carrito as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['nombre']); ?></td>
                                <td><?php echo $item['cantidad']; ?></td>
                                <td>$<?php echo number_format($item['precio_venta'], 2); ?></td>
                                <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Método de pago -->
            <div>
                <div class="form-container">
                    <h2 style="margin-bottom: 20px;">Método de Pago</h2>

                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">
                                <input type="radio" name="metodo_pago" value="efectivo" required>
                                💵 Efectivo
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <input type="radio" name="metodo_pago" value="tarjeta">
                                💳 Tarjeta
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <input type="radio" name="metodo_pago" value="transferencia">
                                📱 Transferencia
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <input type="radio" name="metodo_pago" value="paypal">
                                🅿️ PayPal
                            </label>
                        </div>

                        <div style="background-color: #2c3e50; color: white; padding: 20px; border-radius: 8px; margin: 20px 0;">
                            <div style="font-size: 14px; margin-bottom: 5px;">TOTAL A PAGAR</div>
                            <div style="font-size: 36px; font-weight: bold;">$<?php echo number_format($total, 2); ?></div>
                        </div>

                        <button type="submit" class="btn btn-success" style="width: 100%; padding: 15px; font-size: 18px; cursor: pointer;">
                            ✓ Confirmar Compra
                        </button>

                        <a href="carrito.php" class="btn btn-warning" style="width: 100%; margin-top: 10px; text-align: center; display: block; padding: 15px;">
                            ← Volver al Carrito
                        </a>

                        <p style="font-size: 12px; color: #7f8c8d; margin-top: 15px; text-align: center;">
                            Al seleccionar PayPal, serás redirigido al sitio seguro de PayPal para completar tu pago.
                        </p>
                    </form>
                </div>
            </div>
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
