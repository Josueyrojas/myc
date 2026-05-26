# 💳 INTEGRACIÓN PAYPAL EN CHECKOUT

## Archivos a Crear/Actualizar

### Paso 1: Crear Directorio de Pagos

```bash
mkdir -p pos_php/public/payment
```

### Paso 2: Copiar Archivos PayPal

Copia estos archivos a `pos_php/public/payment/`:

1. **`paypal_gateway.php`** - Clase para gestionar pagos
2. **`paypal_login.php`** - Página simulada de PayPal
3. **`paypal_return.php`** - Handler de respuesta
4. **`paypal_cancel.php`** - Handler de cancelación

---

## Cambios en checkout.php

### Actualizar Métodos de Pago Disponibles

En tu `public/tienda/checkout.php`, actualiza la sección de métodos de pago:

**Antes:**
```html
<div class="payment-methods">
    <label>
        <input type="radio" name="metodo_pago" value="efectivo" checked>
        Efectivo
    </label>
    <label>
        <input type="radio" name="metodo_pago" value="tarjeta">
        Tarjeta de Crédito
    </label>
    <label>
        <input type="radio" name="metodo_pago" value="transferencia">
        Transferencia Bancaria
    </label>
</div>
```

**Después:**
```html
<div class="payment-methods">
    <label>
        <input type="radio" name="metodo_pago" value="efectivo" checked>
        💵 Efectivo
    </label>
    <label>
        <input type="radio" name="metodo_pago" value="tarjeta">
        💳 Tarjeta de Crédito
    </label>
    <label>
        <input type="radio" name="metodo_pago" value="transferencia">
        🏦 Transferencia Bancaria
    </label>
    <label>
        <input type="radio" name="metodo_pago" value="paypal">
        <img src="https://www.paypal.com/logo.png" alt="PayPal" width="60">
    </label>
</div>
```

### Actualizar Procesamiento POST

En tu `public/tienda/checkout.php`, en la sección de procesamiento POST:

**Agregar después de validar el método de pago:**

```php
// Procesar compra si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metodo_pago = sanitize($_POST['metodo_pago'] ?? '');

    // Validar método de pago
    $metodos_validos = ['efectivo', 'tarjeta', 'transferencia', 'paypal'];
    if (!in_array($metodo_pago, $metodos_validos)) {
        $error = "Método de pago inválido";
    } 
    // ========== NUEVO: HANDLE PAYPAL ==========
    else if ($metodo_pago === 'paypal') {
        // Redirigir a PayPal
        require_once '../../public/payment/paypal_gateway.php';
        
        try {
            $pdo = getDBConnection();
            
            // Crear orden temporal en BD
            $stmt = $pdo->prepare("
                INSERT INTO ordenes_paypal (id_usuario, monto_total, estado, fecha_creacion)
                VALUES (?, ?, 'pendiente', NOW())
            ");
            $stmt->execute([$_SESSION['user_id'], $total]);
            $id_orden = $pdo->lastInsertId();
            
            // Guardar items de la orden
            foreach ($items_carrito as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO orden_items_paypal (id_orden, id_producto, cantidad, precio_unitario, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $id_orden,
                    $item['id_producto'],
                    $item['cantidad'],
                    $item['precio_venta'],
                    $item['subtotal']
                ]);
            }
            
            // Generar URL de PayPal
            $currentUrl = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
            $returnUrl = $currentUrl . '/public/payment/paypal_return.php';
            $cancelUrl = $currentUrl . '/public/tienda/checkout.php?cancelled=1';
            
            $paypalUrl = iniciarPagoPayPal($id_orden, $total, $returnUrl, $cancelUrl);
            header('Location: ' . $paypalUrl);
            exit;
            
        } catch (Exception $e) {
            error_log("Error al iniciar pago PayPal: " . $e->getMessage());
            $error = "Error al procesar PayPal. Intenta otro método de pago.";
        }
    }
    // ========== FIN PAYPAL ==========
    else {
        // Procesamiento normal (efectivo, tarjeta, transferencia)
        try {
            $pdo->beginTransaction();
            
            // ... código existente ...
            
        } catch (PDOException $e) {
            error_log("Error en checkout: " . $e->getMessage());
            $error = "Error al procesar la compra";
        }
    }
}
```

---

## Crear Tablas para PayPal

Ejecuta este SQL en phpMyAdmin o en la terminal:

```sql
-- Tabla de órdenes PayPal
CREATE TABLE IF NOT EXISTS ordenes_paypal (
    id_orden INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    monto_total DECIMAL(10, 2) NOT NULL,
    id_transaccion VARCHAR(100),
    estado ENUM('pendiente', 'pagada', 'rechazada', 'cancelada') DEFAULT 'pendiente',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_pago DATETIME,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    INDEX idx_usuario (id_usuario),
    INDEX idx_estado (estado)
);

-- Tabla de items de orden PayPal
CREATE TABLE IF NOT EXISTS orden_items_paypal (
    id_item INT PRIMARY KEY AUTO_INCREMENT,
    id_orden INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_orden) REFERENCES ordenes_paypal(id_orden),
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
    INDEX idx_orden (id_orden)
);
```

---

## Archivo checkout_success.php

Crea `public/tienda/checkout_success.php`:

```php
<?php
require_once '../../config/database.php';

if (!isLoggedIn() || !isCliente()) {
    redirect('../index.php');
}

$orderId = $_GET['order_id'] ?? null;

if (!$orderId) {
    redirect('tienda.php');
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("
    SELECT o.*, GROUP_CONCAT(p.nombre) as productos
    FROM ordenes_paypal o
    LEFT JOIN orden_items_paypal oi ON o.id_orden = oi.id_orden
    LEFT JOIN productos p ON oi.id_producto = p.id_producto
    WHERE o.id_orden = ? AND o.id_usuario = ?
");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$orden = $stmt->fetch();

if (!$orden) {
    redirect('tienda.php?error=not_found');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compra Confirmada - SGIVPOS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .success-icon {
            font-size: 80px;
            color: #27ae60;
            margin-bottom: 20px;
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        p {
            color: #7f8c8d;
            font-size: 16px;
            margin-bottom: 10px;
        }
        .order-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 30px 0;
            text-align: left;
        }
        .btn {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 12px 30px;
            border-radius: 6px;
            text-decoration: none;
            margin-top: 20px;
        }
        .btn:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-icon">
            <i class="bi bi-check-circle-fill"></i>
        </div>
        
        <h1>¡Compra Confirmada! 🎉</h1>
        <p>Tu pedido ha sido procesado exitosamente</p>
        
        <div class="order-details">
            <p><strong>Número de Orden:</strong> #<?php echo htmlspecialchars($orden['id_orden']); ?></p>
            <p><strong>Método de Pago:</strong> PayPal</p>
            <p><strong>Monto Total:</strong> $<?php echo number_format($orden['monto_total'], 2); ?></p>
            <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($orden['fecha_pago'])); ?></p>
        </div>
        
        <p>Hemos enviado los detalles de tu compra a tu correo.</p>
        <p>Nos pondremos en contacto contigo pronto para coordinar la entrega.</p>
        
        <a href="tienda.php" class="btn">Volver a la Tienda</a>
    </div>
</body>
</html>
```

---

## Archivo paypal_cancel.php

Crea `public/payment/paypal_cancel.php`:

```php
<?php
session_start();

// Limpiar sesión de PayPal
unset($_SESSION['paypal_token']);
unset($_SESSION['paypal_order_id']);
unset($_SESSION['paypal_amount']);
unset($_SESSION['paypal_authorized']);

// Redirigir a checkout con mensaje
header('Location: ../tienda/checkout.php?error=paypal_cancelled&msg=Pago%20cancelado%20por%20el%20usuario');
exit;
?>
```

---

## Testing PayPal

### Test 1: Flujo Exitoso

1. Registra cliente
2. Agrega productos al carrito
3. En checkout, selecciona **PayPal**
4. Autoriza el pago
5. Verifica: ✅ Orden creada, ✅ Email enviado, ✅ Stock actualizado

### Test 2: Cancelación

1. En página de PayPal, haz clic en **Cancelar**
2. Verifica: ✅ Regresa a checkout, ✅ Mensaje de error

### Test 3: Pago Rechazado (Simulado)

- 5% de pagos se rechazan automáticamente
- Verifica: ✅ Mensaje de error, ✅ Sin actualización de stock

---

## Estructura de Archivos

```
pos_php/
├── public/
│   ├── payment/
│   │   ├── paypal_gateway.php      ← NEW
│   │   ├── paypal_login.php        ← NEW
│   │   ├── paypal_return.php       ← NEW
│   │   └── paypal_cancel.php       ← NEW
│   └── tienda/
│       ├── checkout.php             ← ACTUALIZADO
│       └── checkout_success.php     ← NEW
├── .env                             ← NEW (configuración SMTP)
└── config/
    └── email.php                    ← (ya existe)
```

---

## ✅ Checklist de Implementación

- [ ] Crear carpeta `public/payment/`
- [ ] Copiar archivos PayPal
- [ ] Crear tablas en BD
- [ ] Actualizar checkout.php
- [ ] Crear checkout_success.php
- [ ] Crear paypal_cancel.php
- [ ] Crear/Actualizar .env
- [ ] Probar flujo completo

---

**¡PayPal está integrado! 💳🚀**
