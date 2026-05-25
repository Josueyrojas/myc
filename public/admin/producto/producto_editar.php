<?php
require_once '../../../config/database.php';

if (!isLoggedIn() || isCliente()) {
    redirect('../index.php');
}

$pdo = getDBConnection();
$id_producto = intval($_GET['id'] ?? 0);

if ($id_producto <= 0) {
    redirect('productos.php');
}

// Obtener producto
$stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = ?");
$stmt->execute([$id_producto]);
$producto = $stmt->fetch();

if (!$producto) {
    redirect('productos.php?error=not_found');
}

// Obtener categorías y proveedores
$categorias = $pdo->query("SELECT * FROM categorias WHERE activo = TRUE ORDER BY nombre")->fetchAll();
$proveedores = $pdo->query("SELECT * FROM proveedores WHERE activo = TRUE ORDER BY nombre")->fetchAll();

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo_barras = sanitize($_POST['codigo_barras'] ?? '');
    $nombre = sanitize($_POST['nombre'] ?? '');
    $descripcion = sanitize($_POST['descripcion'] ?? '');
    $precio_compra = floatval($_POST['precio_compra'] ?? 0);
    $precio_venta = floatval($_POST['precio_venta'] ?? 0);
    $stock_actual = intval($_POST['stock_actual'] ?? 0);
    $stock_minimo = intval($_POST['stock_minimo'] ?? 5);
    $id_categoria = intval($_POST['id_categoria'] ?? 0);
    $id_proveedor = !empty($_POST['id_proveedor']) ? intval($_POST['id_proveedor']) : null;
    
    if (empty($nombre) || $precio_compra <= 0 || $precio_venta <= 0) {
        $error = 'Campos inválidos';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE productos SET
                    codigo_barras = ?,
                    nombre = ?,
                    descripcion = ?,
                    precio_compra = ?,
                    precio_venta = ?,
                    stock_actual = ?,
                    stock_minimo = ?,
                    id_categoria = ?,
                    id_proveedor = ?
                WHERE id_producto = ?
            ");
            
            $stmt->execute([
                $codigo_barras ?: null,
                $nombre,
                $descripcion ?: null,
                $precio_compra,
                $precio_venta,
                $stock_actual,
                $stock_minimo,
                $id_categoria,
                $id_proveedor,
                $id_producto
            ]);
            
            redirect('productos.php?success=updated');
            
        } catch (PDOException $e) {
            error_log("Error al actualizar producto: " . $e->getMessage());
            $error = 'Error al actualizar';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - SGIVPOS</title>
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
        <h1 class="dashboard-title">✏️ Editar Producto</h1>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Código de Barras</label>
                        <input type="text" name="codigo_barras" class="form-input" 
                               value="<?php echo htmlspecialchars($producto['codigo_barras'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nombre del Producto *</label>
                        <input type="text" name="nombre" class="form-input" 
                               value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Categoría *</label>
                        <select name="id_categoria" class="form-select" required>
                            <option value="">Seleccionar</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id_categoria']; ?>"
                                        <?php echo $cat['id_categoria'] == $producto['id_categoria'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Precio de Compra *</label>
                        <input type="number" name="precio_compra" class="form-input" step="0.01" 
                               value="<?php echo $producto['precio_compra']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Precio de Venta *</label>
                        <input type="number" name="precio_venta" class="form-input" step="0.01" 
                               value="<?php echo $producto['precio_venta']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Stock Actual *</label>
                        <input type="number" name="stock_actual" class="form-input" 
                               value="<?php echo $producto['stock_actual']; ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Stock Mínimo *</label>
                        <input type="number" name="stock_minimo" class="form-input" 
                               value="<?php echo $producto['stock_minimo']; ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Proveedor</label>
                    <select name="id_proveedor" class="form-select">
                        <option value="">Sin proveedor</option>
                        <?php foreach ($proveedores as $prov): ?>
                            <option value="<?php echo $prov['id_proveedor']; ?>"
                                    <?php echo $prov['id_proveedor'] == $producto['id_proveedor'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prov['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <input type="text" name="descripcion" class="form-input" 
                           value="<?php echo htmlspecialchars($producto['descripcion'] ?? ''); ?>">
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-success">Guardar Cambios</button>
                    <a href="productos.php" class="btn btn-warning">Cancelar</a>
                </div>
            </form>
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
