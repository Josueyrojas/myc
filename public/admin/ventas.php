<?php
require_once '../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../login.php');
}

$pdo = getDBConnection();

// Obtener productos activos con stock
$stmt = $pdo->query("
    SELECT p.*, c.nombre as nombre_categoria
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
    WHERE p.activo = TRUE AND p.stock_actual > 0
    ORDER BY p.nombre ASC
    LIMIT 50
");
$productos = $stmt->fetchAll();

// Obtener últimas ventas del día
$stmt = $pdo->prepare("
    SELECT v.*, u.nombre as vendedor
    FROM ventas v
    LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
    WHERE DATE(v.fecha_hora) = CURDATE()
    ORDER BY v.fecha_hora DESC
    LIMIT 10
");
$stmt->execute();
$ventas_hoy = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta</title>
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        .pos-product-item {
            background: #ecf0f1;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .pos-product-item:hover {
            background: #3498db;
            color: white;
            transform: translateY(-3px);
        }
        .carrito-temp {
            max-height: 400px;
            overflow-y: auto;
        }
        .carrito-item-temp {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            border-bottom: 1px solid #ecf0f1;
            align-items: center;
        }
    </style>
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
        <h1 class="dashboard-title">💰 Punto de Venta (POS)</h1>

        <?php if (isset($_GET['success']) && $_GET['success'] === 'venta'): ?>
            <div class="alert alert-success">
                ✓ Venta completada exitosamente. Folio: <strong><?php echo htmlspecialchars($_GET['folio'] ?? ''); ?></strong>
            </div>
        <?php endif; ?>

        <div class="pos-container">
            <!-- Sección de Productos -->
            <div class="pos-products">
                <h2 style="margin-bottom: 15px;">📦 Productos Disponibles</h2>
                
                <input type="text" id="buscar-producto" class="search-box" 
                       placeholder="🔍 Buscar producto por nombre o código de barras..."
                       onkeyup="filtrarProductos()">

                <div class="product-grid" id="productos-grid">
                    <?php foreach ($productos as $prod): ?>
                    <div class="pos-product-item producto-item" 
                         data-nombre="<?php echo strtolower($prod['nombre']); ?>"
                         onclick='agregarAlCarrito(<?php echo json_encode([
                             "id" => $prod["id_producto"],
                             "nombre" => $prod["nombre"],
                             "precio" => $prod["precio_venta"],
                             "stock" => $prod["stock_actual"]
                         ]); ?>)'>
                        <div style="font-weight: bold; margin-bottom: 5px;">
                            <?php echo htmlspecialchars($prod['nombre']); ?>
                        </div>
                        <div style="color: #27ae60; font-size: 20px; font-weight: bold;">
                            $<?php echo number_format($prod['precio_venta'], 2); ?>
                        </div>
                        <div style="font-size: 11px; margin-top: 5px; opacity: 0.8;">
                            Stock: <?php echo $prod['stock_actual']; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Carrito de Compra -->
            <div class="pos-cart">
                <h2 style="margin-bottom: 15px;">🛒 Carrito de Venta</h2>
                
                <div class="carrito-temp" id="items-carrito">
                    <p style="text-align: center; color: #7f8c8d; padding: 20px;">
                        Carrito vacío. Selecciona productos.
                    </p>
                </div>

                <div class="cart-total">
                    <div class="total-label">TOTAL A COBRAR</div>
                    <div class="total-amount" id="total-venta">$0.00</div>
                </div>

                <h3 style="margin: 20px 0 15px 0;">💳 Método de Pago</h3>
                <div class="payment-methods">
                    <button class="payment-btn" id="btn-efectivo" onclick="seleccionarPago('efectivo')">
                        <div style="font-size: 24px;">💵</div>
                        <div style="font-size: 12px;">Efectivo</div>
                    </button>
                    <button class="payment-btn" id="btn-tarjeta" onclick="seleccionarPago('tarjeta')">
                        <div style="font-size: 24px;">💳</div>
                        <div style="font-size: 12px;">Tarjeta</div>
                    </button>
                    <button class="payment-btn" id="btn-transferencia" onclick="seleccionarPago('transferencia')">
                        <div style="font-size: 24px;">📱</div>
                        <div style="font-size: 12px;">Transfer.</div>
                    </button>
                </div>

                <form id="form-venta" method="POST" action="procesar_venta.php">
                    <input type="hidden" name="items" id="items-json">
                    <input type="hidden" name="total" id="total-hidden">
                    <input type="hidden" name="metodo_pago" id="metodo-pago">
                    
                    <button type="submit" class="btn btn-success" 
                            style="width: 100%; padding: 15px; font-size: 18px; margin-bottom: 10px;"
                            id="btn-completar" disabled>
                        ✓ Completar Venta
                    </button>
                </form>

                <button class="btn btn-danger" style="width: 100%; padding: 12px;" 
                        onclick="limpiarCarrito()">
                    ✕ Cancelar Venta
                </button>
            </div>
        </div>

        <!-- Últimas ventas del día -->
        <div class="table-container" style="margin-top: 30px;">
            <div class="table-header">
                <h2 class="table-title">📋 Ventas de Hoy</h2>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Hora</th>
                        <th>Total</th>
                        <th>Método</th>
                        <th>Vendedor</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ventas_hoy)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #7f8c8d;">
                                No hay ventas registradas hoy
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ventas_hoy as $venta): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($venta['folio']); ?></strong></td>
                            <td><?php echo date('H:i', strtotime($venta['fecha_hora'])); ?></td>
                            <td style="color: #27ae60; font-weight: bold;">
                                $<?php echo number_format($venta['total'], 2); ?>
                            </td>
                            <td><?php echo ucfirst($venta['metodo_pago']); ?></td>
                            <td><?php echo htmlspecialchars($venta['vendedor'] ?? 'Sistema'); ?></td>
                            <td><span class="badge badge-success">Completada</span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        let carrito = [];
        let metodoPagoSeleccionado = null;

        function agregarAlCarrito(producto) {
            const index = carrito.findIndex(item => item.id === producto.id);
            
            if (index !== -1) {
                if (carrito[index].cantidad < producto.stock) {
                    carrito[index].cantidad++;
                } else {
                    alert('No hay suficiente stock disponible');
                    return;
                }
            } else {
                carrito.push({
                    ...producto,
                    precio: parseFloat(producto.precio) || 0,
                    cantidad: 1
                });
            }
            
            actualizarCarrito();
        }

        function eliminarDelCarrito(index) {
            carrito.splice(index, 1);
            actualizarCarrito();
        }

        function actualizarCantidad(index, cantidad) {
            if (cantidad <= 0) {
                eliminarDelCarrito(index);
            } else if (cantidad <= carrito[index].stock) {
                carrito[index].cantidad = cantidad;
                actualizarCarrito();
            } else {
                alert('No hay suficiente stock');
            }
        }

        function actualizarCarrito() {
            const contenedor = document.getElementById('items-carrito');
            const totalElement = document.getElementById('total-venta');
            
            if (carrito.length === 0) {
                contenedor.innerHTML = '<p style="text-align: center; color: #7f8c8d; padding: 20px;">Carrito vacío. Selecciona productos.</p>';
                totalElement.textContent = '$0.00';
                document.getElementById('btn-completar').disabled = true;
                return;
            }
            
            let html = '';
            let total = 0;
            
            carrito.forEach((item, index) => {
                const precio = Number(item.precio) || 0;
                const subtotal = precio * item.cantidad;
                total += subtotal;
                
                html += `
                    <div class="carrito-item-temp">
                        <div style="flex: 1;">
                            <div style="font-weight: bold;">${item.nombre}</div>
                            <div style="font-size: 12px; color: #7f8c8d;">
                                $${precio.toFixed(2)} x 
                                <input type="number" value="${item.cantidad}" min="1" max="${item.stock}"
                                       style="width: 50px; padding: 2px;" 
                                       onchange="actualizarCantidad(${index}, this.value)">
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: bold; color: #27ae60;">$${subtotal.toFixed(2)}</div>
                            <button onclick="eliminarDelCarrito(${index})" 
                                    style="background: #e74c3c; color: white; border: none; padding: 2px 8px; border-radius: 3px; cursor: pointer; margin-top: 5px;">
                                ✕
                            </button>
                        </div>
                    </div>
                `;
            });
            
            contenedor.innerHTML = html;
            totalElement.textContent = '$' + total.toFixed(2);
            
            document.getElementById('items-json').value = JSON.stringify(carrito);
            document.getElementById('total-hidden').value = total.toFixed(2);
            
            if (metodoPagoSeleccionado) {
                document.getElementById('btn-completar').disabled = false;
            }
        }

        function seleccionarPago(metodo) {
            metodoPagoSeleccionado = metodo;
            document.getElementById('metodo-pago').value = metodo;
            
            document.querySelectorAll('.payment-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.getElementById('btn-' + metodo).classList.add('active');
            
            if (carrito.length > 0) {
                document.getElementById('btn-completar').disabled = false;
            }
        }

        function limpiarCarrito() {
            if (carrito.length > 0) {
                if (confirm('¿Seguro que deseas cancelar la venta?')) {
                    carrito = [];
                    metodoPagoSeleccionado = null;
                    document.querySelectorAll('.payment-btn').forEach(btn => {
                        btn.classList.remove('active');
                    });
                    actualizarCarrito();
                }
            }
        }

        function filtrarProductos() {
            const busqueda = document.getElementById('buscar-producto').value.toLowerCase();
            const productos = document.querySelectorAll('.producto-item');
            
            productos.forEach(prod => {
                const nombre = prod.getAttribute('data-nombre');
                if (nombre.includes(busqueda)) {
                    prod.style.display = 'block';
                } else {
                    prod.style.display = 'none';
                }
            });
        }

        document.getElementById('form-venta').addEventListener('submit', function(e) {
            if (carrito.length === 0) {
                e.preventDefault();
                alert('El carrito está vacío');
                return;
            }
            
            if (!metodoPagoSeleccionado) {
                e.preventDefault();
                alert('Selecciona un método de pago');
                return;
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
