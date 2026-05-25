<?php
session_start();
require_once __DIR__ . '/app/config/database.php';
$pdo = getDBConnection();

// Obtener productos activos con stock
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

// Contar items en carrito si está logueado
$items_carrito = 0;
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'cliente') {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM carrito WHERE id_usuario = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $items_carrito = $stmt->fetch()['total'];
}

$isLoggedIn = isset($_SESSION['user_id']);
$isCliente = $isLoggedIn && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'cliente';
$isAdmin = $isLoggedIn && isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['administrador', 'gerente', 'vendedor']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyC "El Puente" - Mangueras y Conexiones Hidráulicas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/styles.css">
    <style>
        /* Hero Section específico para la página principal */
        .hero-section {
            background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%);
            padding: 28px 16px;
            text-align: center;
            color: white;
            margin-bottom: 28px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
        }

        .hero-section h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 12px;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.18);
        }

        .hero-section p {
            font-size: 16px;
            margin-bottom: 25px;
            opacity: 0.95;
        }

        .hero-section .btn {
            padding: 10px 22px;
            font-size: 14px;
            background: white;
            color: #FF6B35;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
        }

        .hero-section .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
        }

        /* Navbar específica para home */
        .navbar-home {
            background: rgba(44, 62, 80, 0.98);
            backdrop-filter: blur(8px);
            position: sticky;
            top: 0;
            z-index: 1200;
        }

        /* Mejora del navbar-home para móvil */
        .navbar-home .navbar-container {
            flex-wrap: wrap;
            padding: 10px 16px;
            max-width: 100%;
        }

        .navbar-home .navbar-menu {
            background: rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(5px);
            border-radius: 10px;
            margin-top: 8px;
            padding: 6px 0;
        }

        .navbar-home .navbar-menu.open {
            max-height: 350px;
            opacity: 1;
            padding: 10px 0;
        }

        .navbar-home .navbar-menu a {
            padding: 8px 14px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.9);
            border-radius: 6px;
            margin: 2px 6px;
        }

        .navbar-home .navbar-menu a:hover,
        .navbar-home .navbar-menu a.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }

        /* Responsive para navbar-home */
        @media (max-width: 768px) {
            .navbar-home .navbar-container {
                padding: 10px 16px;
                gap: 10px;
            }

            .navbar-home .navbar-brand {
                font-size: 18px;
                order: 1;
                flex: 1;
            }

            .navbar-home .navbar-hamburger {
                order: 2;
                width: 40px;
                height: 40px;
            }

            .navbar-home .navbar-menu {
                order: 3;
                width: 100%;
                margin-top: 10px;
                max-height: 0;
                overflow: hidden;
                opacity: 0;
                transition: all 0.3s ease;
            }

            .navbar-home .navbar-menu.open {
                max-height: 300px;
                opacity: 1;
                padding: 10px 0;
            }

            .navbar-home .navbar-user {
                order: 4;
                width: 100%;
                margin-top: 8px;
                flex-direction: row;
                flex-wrap: wrap;
                gap: 8px;
                justify-content: center;
            }

            .navbar-home .navbar-user .btn {
                font-size: 12px;
                padding: 6px 10px;
            }
        }

        @media (max-width: 480px) {
            .navbar-home .navbar-brand {
                font-size: 16px;
            }

            .navbar-home .navbar-menu a {
                font-size: 13px;
                padding: 8px 12px;
            }

            .navbar-home .navbar-user {
                flex-direction: column;
            }

            .navbar-home .navbar-user .btn {
                width: 100%;
                text-align: center;
            }
        }

        /* Sección de productos */
        .products-section {
            padding: 0 20px;
        }

        .section-title {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
        }

        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 50px 20px;
            margin-top: 80px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }

        .footer h3 {
            margin-bottom: 20px;
            font-size: 20px;
        }

        .footer p {
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.8;
        }

        .footer a {
            color: rgba(255, 255, 255, 0.8);
            display: block;
            margin: 10px 0;
            transition: 0.3s;
        }

        .footer a:hover {
            color: white;
            padding-left: 5px;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            margin-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
        }
    </style>
</head>
<body>
    <!-- Navegación -->
    <nav class="navbar navbar-home">
        <div class="navbar-container">
            <div class="navbar-brand">
                <i class="bi bi-shop"></i>
                MyC "El Puente"
            </div>
            <button class="navbar-hamburger" type="button" aria-label="Abrir menú">
                <i class="bi bi-list"></i>
            </button>
            <ul class="navbar-menu">
                <li><a href="#inicio" class="active">Inicio</a></li>
                <li><a href="#productos">Productos</a></li>
                <li><a href="#nosotros">Nosotros</a></li>
                <li><a href="#contacto">Contacto</a></li>
            </ul>
            <div class="navbar-user">
                <?php if ($isLoggedIn): ?>
                    <?php if ($isAdmin): ?>
                        <a href="public/admin/dashboard.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-speedometer2"></i> Panel Admin
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($isCliente): ?>
                        <a href="public/tienda/carrito.php" class="btn btn-success btn-sm">
                            <i class="bi bi-cart3"></i> Carrito (<?php echo $items_carrito; ?>)
                        </a>
                        <a href="public/tienda/mis-compras.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-bag-check"></i> Mis Compras
                        </a>
                    <?php endif; ?>
                    
                    <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?></div>
                    <span><?php echo $_SESSION['user_name']; ?></span>
                    <a href="public/logout.php" style="margin-left: 15px; color: #ecf0f1;">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                <?php else: ?>
                    <a href="public/login.php" class="btn btn-primary">
                        <i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión
                    </a>
                    <a href="public/register.php" class="btn btn-success" style="margin-left: 10px;">
                        <i class="bi bi-person-plus"></i> Registrarse
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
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

    <!-- Hero Section -->
    <div class="hero-section" id="inicio">
        <div style="flex: 1;">
            <h1 style="margin-bottom: 20px;">
                <i class="bi bi-wrench" style="margin-right: 10px;"></i>
                Todo lo que Necesitas para tu Proyecto Industrial
            </h1>
            <p style="font-size: 18px; margin-bottom: 30px; line-height: 1.6; color: rgba(255,255,255,0.95);">
                <strong>MyC "El Puente"</strong> - Expertos en Mangueras Hidráulicas y Conexiones Profesionales
            </p>
            
            <!-- Features -->
            <div style="display: flex; gap: 40px; margin-bottom: 40px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 12px; color: white;">
                    <div style="background: rgba(255,255,255,0.2); padding: 12px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-box-seam" style="font-size: 24px;"></i>
                    </div>
                    <span style="font-weight: 600;">+500 Productos</span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px; color: white;">
                    <div style="background: rgba(255,255,255,0.2); padding: 12px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-truck" style="font-size: 24px;"></i>
                    </div>
                    <span style="font-weight: 600;">Entrega Rápida</span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px; color: white;">
                    <div style="background: rgba(255,255,255,0.2); padding: 12px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-shield-check" style="font-size: 24px;"></i>
                    </div>
                    <span style="font-weight: 600;">Garantía Profesional</span>
                </div>
            </div>
            
            <!-- CTA Buttons -->
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="#productos" class="btn btn-primary" style="padding: 14px 30px; font-size: 16px; font-weight: 600;">
                    <i class="bi bi-basket"></i> Ver Catálogo
                </a>
                <a href="tel:+1234567890" class="btn" style="padding: 14px 30px; background: rgba(255,255,255,0.2); color: white; border: 2px solid white; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="bi bi-telephone"></i> Llamar Ahora
                </a>
            </div>
        </div>
        
        <div style="flex: 1; text-align: center; opacity: 0.28; display: flex; align-items: center; justify-content: center; font-size: 110px;">
            <i class="bi bi-tools"></i>
        </div>
    </div>

    <!-- CATEGORÍAS DESTACADAS -->
    <section style="padding: 60px 20px; background: linear-gradient(135deg, #f5f5f5 0%, #eeeeee 100%); margin: 0;">
        <div class="container" style="max-width: 1200px; margin: 0 auto;">
            <h2 style="text-align: center; font-size: 32px; margin-bottom: 50px; color: #212121; font-weight: 700;">
                <i class="bi bi-grid-3x3-gap" style="margin-right: 10px;"></i> Nuestras Categorías
            </h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px;">
                <?php foreach ($categorias as $cat): ?>
                <a href="index.php?categoria=<?php echo $cat['id_categoria']; ?>" 
                   style="background: white; padding: 30px 20px; border-radius: 12px; text-align: center; 
                          text-decoration: none; color: inherit; box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                          transition: all 0.3s ease; display: flex; flex-direction: column; align-items: center;
                          border: 2px solid transparent;">
                    <i class="bi bi-tools" style="font-size: 48px; color: #FF6B35; margin-bottom: 15px;"></i>
                    <h3 style="font-size: 16px; font-weight: 600; margin-bottom: 8px; color: #212121;">
                        <?php echo htmlspecialchars($cat['nombre']); ?>
                    </h3>
                    <p style="font-size: 13px; color: #757575; margin: 0;">
                        Ver productos →
                    </p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- SECCIÓN: POR QUÉ ELEGIRNOS -->
    <section style="padding: 60px 20px; background: white; margin: 0;">
        <div class="container" style="max-width: 1200px; margin: 0 auto;">
            <h2 style="text-align: center; font-size: 32px; margin-bottom: 50px; color: #212121; font-weight: 700;">
                <i class="bi bi-star" style="margin-right: 10px;"></i> ¿Por qué elegirnos?
            </h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                <div style="text-align: center; padding: 30px;">
                    <div style="background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%); width: 70px; height: 70px; 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="bi bi-check-circle" style="font-size: 36px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 600; color: #212121; margin-bottom: 12px;">
                        Calidad Garantizada
                    </h3>
                    <p style="color: #757575; line-height: 1.6;">
                        Productos de marcas confiables con especificaciones industriales verificadas
                    </p>
                </div>
                
                <div style="text-align: center; padding: 30px;">
                    <div style="background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%); width: 70px; height: 70px; 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="bi bi-lightning-charge" style="font-size: 36px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 600; color: #212121; margin-bottom: 12px;">
                        Entrega Rápida
                    </h3>
                    <p style="color: #757575; line-height: 1.6;">
                        Envío en 24-48 horas a nivel nacional. Stock disponible para pedidos urgentes
                    </p>
                </div>
                
                <div style="text-align: center; padding: 30px;">
                    <div style="background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%); width: 70px; height: 70px; 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="bi bi-telephone" style="font-size: 36px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 600; color: #212121; margin-bottom: 12px;">
                        Soporte Técnico
                    </h3>
                    <p style="color: #757575; line-height: 1.6;">
                        Asesoría profesional en selección de productos y especificaciones técnicas
                    </p>
                </div>
                
                <div style="text-align: center; padding: 30px;">
                    <div style="background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%); width: 70px; height: 70px; 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="bi bi-wallet2" style="font-size: 36px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 600; color: #212121; margin-bottom: 12px;">
                        Mejores Precios
                    </h3>
                    <p style="color: #757575; line-height: 1.6;">
                        Precios competitivos. Descuentos por volumen y clientela regular
                    </p>
                </div>
                
                <div style="text-align: center; padding: 30px;">
                    <div style="background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%); width: 70px; height: 70px; 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="bi bi-box-seam" style="font-size: 36px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 600; color: #212121; margin-bottom: 12px;">
                        Variedad Completa
                    </h3>
                    <p style="color: #757575; line-height: 1.6;">
                        +500 productos: SAE, JIC, NPT y otros estándares industriales
                    </p>
                </div>
                
                <div style="text-align: center; padding: 30px;">
                    <div style="background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%); width: 70px; height: 70px; 
                                border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                        <i class="bi bi-shield-check" style="font-size: 36px; color: white;"></i>
                    </div>
                    <h3 style="font-size: 18px; font-weight: 600; color: #212121; margin-bottom: 12px;">
                        Garantía
                    </h3>
                    <p style="color: #757575; line-height: 1.6;">
                        Garantía de origen en todos nuestros productos. Soporte post-venta
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contenido Principal -->
    <div class="container products-section" id="productos">
        <h2 class="section-title">
            <i class="bi bi-grid-3x3-gap"></i>
            Nuestros Productos
        </h2>

        <!-- Filtros -->
        <div class="form-container">
            <form method="GET" action="index.php">
                <div class="form-row">
                    <div class="form-group">
                        <input type="text" name="busqueda" class="form-input" 
                               placeholder="🔍 Buscar productos..." 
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
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Buscar
                        </button>
                        <a href="index.php" class="btn btn-warning">
                            <i class="bi bi-x-circle"></i> Limpiar
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <?php if (isset($_GET['login_required'])): ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i>
                Debes <a href="public/login.php">iniciar sesión</a> para agregar productos al carrito.
            </div>
        <?php endif; ?>

        <!-- Grid de productos -->
        <div class="product-grid">
            <?php foreach ($productos as $producto): ?>
            <div class="product-item" style="position: relative; overflow: hidden;">
                <!-- Badge de disponibilidad -->
                <?php if ($producto['stock_actual'] > 10): ?>
                    <div style="position: absolute; top: 10px; right: 10px; background: #2E7D32; color: white; 
                                padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; z-index: 10;">
                        EN STOCK
                    </div>
                <?php elseif ($producto['stock_actual'] > 0): ?>
                    <div style="position: absolute; top: 10px; right: 10px; background: #F57C00; color: white; 
                                padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; z-index: 10;">
                        POCAS
                    </div>
                <?php endif; ?>
                
                <!-- Imagen/Icono mejorado -->
                <div style="background: linear-gradient(135deg, #FF6B35 0%, #D32F2F 100%); 
                            border-radius: 8px; padding: 30px; text-align: center; margin-bottom: 15px;">
                    <i class="bi bi-tools" style="font-size: 48px; color: white;"></i>
                </div>
                
                <!-- Nombre del producto -->
                <div class="product-name" style="font-size: 16px; font-weight: 600; color: #212121; margin-bottom: 8px;">
                    <?php echo htmlspecialchars($producto['nombre']); ?>
                </div>
                
                <!-- Categoría y Código -->
                <div style="color: #757575; font-size: 12px; margin-bottom: 8px;">
                    <i class="bi bi-tag"></i> <strong><?php echo htmlspecialchars($producto['nombre_categoria'] ?? 'Sin categoría'); ?></strong>
                </div>
                
                <!-- Descripción -->
                <?php if ($producto['descripcion']): ?>
                <div style="color: #9E9E9E; font-size: 13px; margin: 10px 0; min-height: 40px; line-height: 1.4;">
                    <?php echo htmlspecialchars(substr($producto['descripcion'], 0, 70)) . (strlen($producto['descripcion']) > 70 ? '...' : ''); ?>
                </div>
                <?php endif; ?>
                
                <!-- Rating (visual) -->
                <div style="margin: 10px 0; color: #FFC107;">
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-fill"></i>
                    <i class="bi bi-star-half"></i>
                </div>
                
                <!-- Stock disponible -->
                <div style="font-size: 12px; color: #757575; margin-bottom: 12px; font-weight: 500;">
                    Stock: <strong><?php echo $producto['stock_actual']; ?></strong> unidades
                </div>
                
                <!-- Precio destacado -->
                <div class="product-price" style="background: #f5f5f5; padding: 12px; border-radius: 6px; 
                                                 text-align: center; margin-bottom: 15px; border-left: 4px solid #FF6B35;">
                    <div style="font-size: 24px; font-weight: 700; color: #FF6B35;">
                        $<?php echo number_format($producto['precio_venta'], 2); ?>
                    </div>
                </div>
                
                <!-- Acciones -->
                <?php if ($producto['stock_actual'] > 0): ?>
                    <?php if ($isCliente): ?>
                        <form method="POST" action="public/tienda/agregar_carrito.php">
                            <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">
                            <button type="submit" class="btn btn-success" style="width: 100%; margin-bottom: 8px; font-weight: 600;">
                                <i class="bi bi-cart-plus"></i> Agregar al Carrito
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="public/login.php?redirect=add_to_cart&product=<?php echo $producto['id_producto']; ?>" 
                           class="btn btn-primary" style="width: 100%; text-align: center; display: block; font-weight: 600;">
                            <i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <button class="btn btn-danger" style="width: 100%;" disabled>
                        <i class="bi bi-x-circle"></i> Agotado
                    </button>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($productos)): ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <i class="bi bi-inbox" style="font-size: 64px; color: #bdc3c7;"></i>
            <p style="font-size: 18px; color: #7f8c8d; margin-top: 20px;">No se encontraron productos</p>
            <a href="index.php" class="btn btn-primary" style="margin-top: 20px;">
                <i class="bi bi-arrow-clockwise"></i> Ver todos los productos
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="footer" id="contacto">
        <div class="footer-content">
            <div>
                <h3><i class="bi bi-shop"></i> MyC "El Puente"</h3>
                <p>Tu proveedor de confianza en mangueras y conexiones hidráulicas de alta calidad.</p>
                <p><i class="bi bi-geo-alt"></i> Celaya, Guanajuato, México</p>
            </div>
            <div id="nosotros">
                <h3><i class="bi bi-info-circle"></i> Sobre Nosotros</h3>
                <p>Especializados en mangueras hidráulicas, conexiones industriales y accesorios de alta calidad para sistemas hidráulicos.</p>
            </div>
            <div>
                <h3><i class="bi bi-link-45deg"></i> Enlaces</h3>
                <a href="#inicio">Inicio</a>
                <a href="#productos">Productos</a>
                <a href="#nosotros">Nosotros</a>
                <a href="public/login.php">Iniciar Sesión</a>
            </div>
            <div>
                <h3><i class="bi bi-envelope"></i> Contacto</h3>
                <p><i class="bi bi-telephone"></i> Teléfono: Próximamente</p>
                <p><i class="bi bi-envelope"></i> Email: info@mycelpuente.com</p>
                <p><i class="bi bi-clock"></i> Lun - Vie: 8:00 AM - 6:00 PM</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 MyC "El Puente". Todos los derechos reservados.</p>
            <p>Sistema SGIVPOS - Mangueras y Conexiones Hidráulicas</p>
        </div>
    </footer>
</body>
</html>