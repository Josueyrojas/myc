<?php
require_once '../../config/database.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

if (!isCliente()) {
    redirect('../admin/dashboard.php');
}

$pdo = getDBConnection();

// Obtener productos activos
$busqueda = $_GET['busqueda'] ?? '';
$categoria = $_GET['categoria'] ?? '';

$sql = "SELECT p.*, c.nombre as nombre_categoria 
        FROM productos p
        LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
        WHERE p.activo = TRUE AND p.stock_actual > 0";

if ($busqueda) {
    $sql .= " AND p.nombre LIKE :busqueda";
}

if ($categoria) {
    $sql .= " AND p.id_categoria = :categoria";
}

$sql .= " ORDER BY p.nombre ASC";

$stmt = $pdo->prepare($sql);

if ($busqueda) {
    $stmt->bindValue(':busqueda', '%' . $busqueda . '%');
}
if ($categoria) {
    $stmt->bindValue(':categoria', $categoria);
}

$stmt->execute();
$productos = $stmt->fetchAll();

// Obtener categorías para filtro
$stmt = $pdo->query("SELECT * FROM categorias WHERE activo = TRUE ORDER BY nombre");
$categorias = $stmt->fetchAll();

// Contar items en carrito
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM carrito WHERE id_usuario = ?");
$stmt->execute([$_SESSION['user_id']]);
$items_carrito = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda - SGIVPOS</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <!-- Navegación -->
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">🛒 Tienda SGIVPOS</div>
            <button class="navbar-hamburger" type="button" aria-label="Abrir menú"><i class="bi bi-list"></i></button>
            <ul class="navbar-menu">
                <li><a href="index.php" class="active">Productos</a></li>
                <li><a href="carrito.php">Carrito (<?php echo $items_carrito; ?>)</a></li>
                <li><a href="mis-compras.php">Mis Compras</a></li>
            </ul>
            <div class="navbar-user">
                <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                <span><?php echo $_SESSION['user_name']; ?></span>
                <a href="../logout.php" style="margin-left: 15px; color: #ecf0f1;">Salir</a>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container">
        <h1 class="dashboard-title">Catálogo de Productos</h1>

        <!-- Filtros -->
        <div class="form-container">
            <form method="GET" action="index.php">
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" name="busqueda" class="form-input" 
                               placeholder="Buscar productos..." 
                               value="<?php echo htmlspecialchars($busqueda); ?>">
                    </div>
                    <div class="form-group">
                        <select name="categoria" class="form-select">
                            <option value="">Todas las categorías</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id_categoria']; ?>" 
                                        <?php echo $categoria == $cat['id_categoria'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Buscar</button>
                        <a href="index.php" class="btn btn-warning">Limpiar</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Grid de productos -->
        <div class="product-grid">
            <?php foreach ($productos as $producto): ?>
            <div class="product-item" style="cursor: default; background: white; padding: 20px;">
                <div class="product-name" style="color: #2c3e50;">
                    <?php echo htmlspecialchars($producto['nombre']); ?>
                </div>
                <div style="color: #7f8c8d; font-size: 12px; margin: 5px 0;">
                    <?php echo htmlspecialchars($producto['nombre_categoria'] ?? 'Sin categoría'); ?>
                </div>
                <div class="product-price" style="color: #27ae60; font-size: 24px; margin: 10px 0;">
                    $<?php echo number_format($producto['precio_venta'], 2); ?>
                </div>
                <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 10px;">
                    Stock: <?php echo $producto['stock_actual']; ?>
                </div>
                <form method="POST" action="agregar_carrito.php">
                    <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">
                    <button type="submit" class="btn btn-success btn-sm" style="width: 100%;">
                        Agregar al Carrito
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($productos)): ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 8px;">
            <p style="font-size: 18px; color: #7f8c8d;">No se encontraron productos</p>
        </div>
        <?php endif; ?>
    </div>
<script>
/**
 * MENÚ HAMBURGUESA RESPONSIVO MEJORADO
 */
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.navbar-hamburger');
    const menu = document.querySelector('.navbar-menu');
    const menuLinks = document.querySelectorAll('.navbar-menu a');

    // 1. ABRIR/CERRAR MENÚ CON BOTÓN HAMBURGUESA
    if (hamburger && menu) {
        hamburger.addEventListener('click', function(e) {
            e.stopPropagation();
            menu.classList.toggle('open');
            const isOpen = menu.classList.contains('open');
            hamburger.setAttribute('aria-expanded', isOpen);
        });
    }

    // 2. CERRAR MENÚ AL HACER CLICK EN UN ENLACE
    menuLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (menu) {
                menu.classList.remove('open');
                hamburger?.setAttribute('aria-expanded', 'false');
            }
        });
    });

    // 3. CERRAR MENÚ AL HACER CLICK FUERA
    document.addEventListener('click', function(e) {
        if (menu && hamburger && menu.classList.contains('open')) {
            if (!menu.contains(e.target) && !hamburger.contains(e.target)) {
                menu.classList.remove('open');
                hamburger.setAttribute('aria-expanded', 'false');
            }
        }
    });

    // 4. CERRAR MENÚ AL REDIMENSIONAR
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && menu) {
            menu.classList.remove('open');
            hamburger?.setAttribute('aria-expanded', 'false');
        }
    });

    // 5. SOPORTE PARA TECLA ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && menu && menu.classList.contains('open')) {
            menu.classList.remove('open');
            hamburger?.setAttribute('aria-expanded', 'false');
            hamburger?.focus();
        }
    });

    // BONUS: DETECTAR ENLACE ACTIVO
    const currentLocation = location.pathname;
    const allMenuItems = document.querySelectorAll('.navbar-menu a');
    allMenuItems.forEach(item => {
        if (item.pathname === currentLocation) {
            item.classList.add('active');
        }
    });
});
</script>
</body>
</html>
