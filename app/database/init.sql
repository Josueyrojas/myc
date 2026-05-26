-- Base de datos para Sistema POS
-- Creada automáticamente por Docker

USE pos_database;

-- Tabla de Roles
CREATE TABLE IF NOT EXISTS roles (
    id_rol INT PRIMARY KEY AUTO_INCREMENT,
    nombre_rol VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Categorías
CREATE TABLE IF NOT EXISTS categorias (
    id_categoria INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Proveedores
CREATE TABLE IF NOT EXISTS proveedores (
    id_proveedor INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    contacto VARCHAR(100),
    telefono VARCHAR(20),
    email VARCHAR(100),
    direccion TEXT,
    activo BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Productos
CREATE TABLE IF NOT EXISTS productos (
    id_producto INT PRIMARY KEY AUTO_INCREMENT,
    codigo_barras VARCHAR(50) UNIQUE,
    nombre VARCHAR(200) NOT NULL,
    descripcion TEXT,
    precio_compra DECIMAL(10,2) NOT NULL,
    precio_venta DECIMAL(10,2) NOT NULL,
    stock_actual INT DEFAULT 0,
    stock_minimo INT DEFAULT 5,
    id_categoria INT,
    id_proveedor INT,
    imagen VARCHAR(255),
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria),
    FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Movimientos de Inventario
CREATE TABLE IF NOT EXISTS movimientos_inventario (
    id_movimiento INT PRIMARY KEY AUTO_INCREMENT,
    id_producto INT NOT NULL,
    tipo ENUM('entrada', 'salida') NOT NULL,
    cantidad INT NOT NULL,
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_usuario INT NOT NULL,
    observaciones TEXT,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Ventas
CREATE TABLE IF NOT EXISTS ventas (
    id_venta INT PRIMARY KEY AUTO_INCREMENT,
    folio VARCHAR(50) UNIQUE NOT NULL,
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL,
    id_usuario INT,
    id_cliente INT,
    metodo_pago ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL,
    estado ENUM('pendiente', 'completada', 'cancelada') DEFAULT 'completada',
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    FOREIGN KEY (id_cliente) REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Detalles de Venta
CREATE TABLE IF NOT EXISTS detalles_venta (
    id_detalle INT PRIMARY KEY AUTO_INCREMENT,
    id_venta INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES ventas(id_venta) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Carrito de Compras (para clientes)
CREATE TABLE IF NOT EXISTS carrito (
    id_carrito INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    fecha_agregado DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (id_usuario, id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================
-- DATOS INICIALES
-- =============================================

-- Insertar Roles
INSERT INTO roles (nombre_rol, descripcion) VALUES
('administrador', 'Acceso completo al sistema'),
('gerente', 'Gestión de inventario y reportes'),
('vendedor', 'Punto de venta'),
('cliente', 'Compras en línea');

-- Insertar Usuarios (contraseñas de ejemplo: password para todos los usuarios de demo)
-- Password hash para "password"
INSERT INTO usuarios (nombre, email, password_hash, id_rol) VALUES
('Administrador', 'admin@pos.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Gerente Principal', 'gerente@pos.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
('Juan Vendedor', 'vendedor@pos.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3),
('Cliente Demo', 'cliente@pos.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4);

-- Insertar Categorías
INSERT INTO categorias (nombre, descripcion) VALUES
('Bebidas', 'Refrescos, jugos, agua'),
('Abarrotes', 'Productos básicos de despensa'),
('Lácteos', 'Leche, yogurt, quesos'),
('Botanas', 'Frituras, galletas, dulces'),
('Panadería', 'Pan, pasteles, tortillas'),
('Limpieza', 'Jabones, detergentes, desinfectantes'),
('Frutas y Verduras', 'Productos frescos'),
('Carnes', 'Res, pollo, cerdo, pescado');

-- Insertar Proveedores
INSERT INTO proveedores (nombre, contacto, telefono, email, direccion) VALUES
('Proveedora del Norte', 'Carlos Ramírez', '33-1234-5678', 'contacto@norte.com', 'Av. Principal 123, Guadalajara'),
('Mayorista López', 'María López', '33-2345-6789', 'ventas@lopez.com', 'Calle Comercio 456, Guadalajara'),
('Abarrotes Guadalajara', 'José Hernández', '33-3456-7890', 'info@abarrotesguad.com', 'Mercado Central Local 12'),
('Distribuidora Central', 'Ana Martínez', '33-4567-8901', 'central@distribuidora.com', 'Zona Industrial 789');

-- Insertar Productos
INSERT INTO productos (codigo_barras, nombre, descripcion, precio_compra, precio_venta, stock_actual, stock_minimo, id_categoria, id_proveedor) VALUES
('7501234567890', 'Coca Cola 600ml', 'Refresco de cola', 12.00, 15.00, 250, 20, 1, 1),
('7501234567891', 'Pan de Caja Bimbo', 'Pan blanco integral', 25.00, 30.00, 120, 10, 5, 2),
('7501234567892', 'Leche Lala 1L', 'Leche entera pasteurizada', 18.00, 21.00, 85, 15, 3, 2),
('7501234567893', 'Sabritas Original 45g', 'Papas fritas saladas', 12.00, 15.00, 200, 30, 4, 1),
('7501234567894', 'Aceite Capullo 1L', 'Aceite vegetal comestible', 38.00, 44.00, 45, 10, 2, 3),
('7501234567895', 'Azúcar Estándar 1kg', 'Azúcar refinada', 22.00, 28.00, 60, 15, 2, 3),
('7501234567896', 'Arroz Morelos 1kg', 'Arroz blanco grano largo', 20.00, 25.00, 75, 12, 2, 3),
('7501234567897', 'Frijol Negro 1kg', 'Frijol negro seleccionado', 25.00, 32.00, 50, 10, 2, 3),
('7501234567898', 'Papel Higiénico Pétalo', 'Rollo doble hoja', 35.00, 42.00, 90, 20, 6, 4),
('7501234567899', 'Jabón Zote 200g', 'Jabón para ropa', 10.00, 14.00, 85, 15, 6, 4),
('7501234567900', 'Agua Ciel 1L', 'Agua purificada', 8.00, 10.00, 300, 50, 1, 1),
('7501234567901', 'Café Nescafé Classic 200g', 'Café soluble', 70.00, 85.00, 40, 10, 2, 3),
('7501234567902', 'Cereal Zucaritas 500g', 'Cereal de maíz azucarado', 45.00, 55.00, 65, 15, 2, 2),
('7501234567903', 'Atún Tuny 140g', 'Atún en agua', 18.00, 22.00, 120, 20, 2, 3),
('7501234567904', 'Galletas Marías 200g', 'Galletas tradicionales', 15.00, 19.00, 95, 15, 4, 2);

-- Insertar algunas ventas de ejemplo
INSERT INTO ventas (folio, total, id_usuario, metodo_pago, estado) VALUES
('VTA-2025-001', 147.00, 3, 'efectivo', 'completada'),
('VTA-2025-002', 235.00, 3, 'tarjeta', 'completada'),
('VTA-2025-003', 89.00, 3, 'efectivo', 'completada');

-- Insertar detalles de ventas
INSERT INTO detalles_venta (id_venta, id_producto, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 2, 15.00, 30.00),
(1, 2, 1, 30.00, 30.00),
(1, 4, 3, 15.00, 45.00),
(1, 3, 2, 21.00, 42.00),
(2, 1, 5, 15.00, 75.00),
(2, 5, 2, 44.00, 88.00),
(2, 6, 3, 28.00, 84.00),
(3, 4, 4, 15.00, 60.00),
(3, 10, 2, 14.00, 28.00);

-- Crear índices para mejorar rendimiento
CREATE INDEX idx_productos_codigo ON productos(codigo_barras);
CREATE INDEX idx_productos_categoria ON productos(id_categoria);
CREATE INDEX idx_ventas_fecha ON ventas(fecha_hora);
CREATE INDEX idx_usuarios_email ON usuarios(email);
CREATE INDEX idx_carrito_usuario ON carrito(id_usuario);

-- ============================================================
-- Tabla de Recuperación de Contraseña (Sprint 6/8)
-- ============================================================
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
