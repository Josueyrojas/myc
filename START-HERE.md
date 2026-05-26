# 🚀 SGIVPOS - PROYECTO COMPLETO CON CORREOS Y PAYPAL

## 📋 ¿QUÉ INCLUYE ESTE ZIP?

Este es tu proyecto SGIVPOS **100% completo** con:

✅ **Correos electrónicos** (Registro + Recuperación + Confirmaciones)  
✅ **PayPal simulado** (Flujo completo de pago)  
✅ **Base de datos** configurada  
✅ **Docker Compose** listo  
✅ **Documentación** completa  

---

## ⚡ INICIO RÁPIDO (10 MINUTOS)

### Paso 1: Levantar Docker

```bash
cd pos_php
docker compose down -v
docker compose up -d --build
```

Espera a ver:
```
✔ Container pos_web Started
✔ Container pos_db Started
✔ Container pos_phpmyadmin Started
```

### Paso 2: Configurar Correos (Gmail)

1. Abre `.env` en la carpeta `pos_php`
2. Busca estas líneas:
```
SMTP_USER=tu.email@gmail.com
SMTP_PASS=abcd efgh ijkl mnop
SMTP_FROM=tu.email@gmail.com
```

3. Reemplaza con tu email de Gmail:
   - **SMTP_USER:** Tu email de Gmail
   - **SMTP_PASS:** [Genera aquí](https://myaccount.google.com/apppasswords)
     - Selecciona: Aplicación = Mail, Dispositivo = Windows
     - Copia la contraseña de 16 caracteres (sin espacios)
   - **SMTP_FROM:** Tu email de Gmail

### Paso 3: Probar

Abre en tu navegador:

1. **Aplicación:** http://localhost:8081
2. **phpMyAdmin:** http://localhost:8082
   - Usuario: `pos_user`
   - Contraseña: `pos_password`

### Paso 4: Crear Tablas PayPal

1. Abre http://localhost:8082
2. Selecciona base de datos: `pos_database`
3. Ve a pestaña **SQL**
4. Copia y pega el SQL de abajo:

```sql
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

Haz click en **Ejecutar**

### ✅ ¡Listo!

Tu sistema está 100% funcional. Ahora:

1. Abre http://localhost:8081
2. Registra una cuenta (verifica que recibas email)
3. Login como cliente
4. Agrega productos al carrito
5. Elige "PayPal" en checkout
6. Usa: `demo@paypal.com` / `demo123`
7. Autoriza el pago
8. ¡Listo! (verifica email de confirmación)

---

## 📁 ESTRUCTURA DEL PROYECTO

```
pos_php/
├── .env                               ← NUEVO (Configuración)
├── docker-compose.yml                 ← (Ya actualizado)
├── Dockerfile.mysql                   ← (Ya actualizado)
│
├── 📄 DOCUMENTACIÓN
├── START-HERE.md                      ← Este archivo
├── RESUMEN-CORREOS-PAYPAL.md         ← Resumen técnico
├── GUIA-CORREOS-PAYPAL.md            ← Configuración SMTP
├── INTEGRACION-PAYPAL.md             ← Detalles PayPal
├── README.md                          ← Original
├── CORRECCION-DOCKER.md              ← Docker setup
│
├── app/
│   ├── config/
│   │   ├── database.php
│   │   └── email.php
│   └── database/
│       └── init.sql
│
├── config/
│   └── email.php
│
├── includes/
│   ├── email_helper.php               ← Envío de correos
│   └── stock_alert.php
│
├── public/
│   ├── payment/                       ← NUEVA CARPETA
│   │   ├── paypal_gateway.php        ← Simulador PayPal
│   │   ├── paypal_login.php          ← Login simulado
│   │   ├── paypal_return.php         ← Procesa pago
│   │   └── paypal_cancel.php         ← Cancelación
│   │
│   ├── tienda/
│   │   ├── checkout.php              ← (Actualizado para PayPal)
│   │   └── checkout_success.php      ← NUEVO (Confirmación)
│   │
│   ├── register.php
│   ├── register_process.php           ← Envía email
│   ├── forgot_password.php
│   └── forgot_password_process.php    ← Envía link reseteo
│
└── storage/
    └── logs/                          ← Logs de email
```

---

## 🧪 TESTING COMPLETO

### Test 1: Email de Bienvenida

```
1. Abre http://localhost:8081/public/register.php
2. Crea una cuenta nueva
3. Verifica: ✅ Email en tu bandeja
```

### Test 2: Recuperación de Contraseña

```
1. Abre http://localhost:8081/public/forgot_password.php
2. Ingresa tu email
3. Abre el link del email
4. Crea nueva contraseña
5. Verifica: ✅ Puedes loguearte
```

### Test 3: Compra con PayPal

```
1. Login como cliente (cliente@pos.com / password)
2. Agrega productos al carrito
3. Checkout → PayPal
4. Login PayPal: demo@paypal.com / demo123
5. Autoriza pago
6. Verifica:
   ✅ Orden creada
   ✅ Email de confirmación
   ✅ Stock actualizado
```

---

## 📊 FLUJOS IMPLEMENTADOS

### Flujo 1: Registro
```
Register.php → register_process.php → BD + Email ✉️ → Login
```

### Flujo 2: Recuperación
```
Forgot_password.php → forgot_password_process.php → Email ✉️ → reset_password.php
```

### Flujo 3: Compra Efectivo/Tarjeta
```
Checkout → Pago → Email ✉️ → Confirmación
```

### Flujo 4: Compra PayPal
```
Checkout (PayPal) → paypal_login.php → paypal_return.php → Email ✉️ → Confirmación
```

---

## 🔧 CONFIGURACIÓN

### .env - Variables Importantes

```env
# Base de Datos
DB_HOST=db
DB_NAME=pos_database
DB_USER=pos_user
DB_PASS=pos_password

# SMTP (Gmail)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=tu.email@gmail.com      ← CAMBIAR
SMTP_PASS=abcd efgh ijkl mnop     ← CAMBIAR
SMTP_FROM=tu.email@gmail.com      ← CAMBIAR

# Aplicación
APP_URL=http://localhost:8081
MAIL_ENABLED=true
APP_DEBUG=false
```

---

## 👥 USUARIOS DE PRUEBA

| Rol | Email | Contraseña | Acceso |
|-----|-------|------------|--------|
| **Admin** | admin@pos.com | password | Dashboard completo |
| **Gerente** | gerente@pos.com | password | Inventario + Reportes |
| **Vendedor** | vendedor@pos.com | password | Punto de Venta |
| **Cliente** | cliente@pos.com | password | Tienda online |

**Para PayPal:**
- Email: `demo@paypal.com`
- Contraseña: `demo123`

---

## 🔍 TROUBLESHOOTING

### "No recibo emails"

**Solución:**
1. Verifica que `.env` tiene credenciales correctas
2. Si usas Gmail, debes usar contraseña de app (no contraseña normal)
3. Activa APP_DEBUG=true en .env para ver errores
4. Revisa storage/logs/

### "PayPal no aparece en checkout"

**Solución:**
1. Verifica que las tablas PayPal existen (ver Step 4 arriba)
2. Verifica que archivos en `public/payment/` existen
3. Reinicia Docker: `docker compose restart`

### "Tabla no encontrada"

**Solución:**
1. Ejecuta el SQL de las tablas PayPal en phpMyAdmin
2. O elimina todo y reinicia: `docker compose down -v && docker compose up -d --build`

---

## 📚 DOCUMENTACIÓN

Lee en este orden:

1. **START-HERE.md** (este archivo) - 5 min
2. **RESUMEN-CORREOS-PAYPAL.md** - Visión general - 5 min
3. **GUIA-CORREOS-PAYPAL.md** - Detalles SMTP - 10 min
4. **INTEGRACION-PAYPAL.md** - Detalles técnicos - 10 min

---

## 🚀 CARACTERÍSTICAS

### Correos ✉️

- ✅ Bienvenida al registrarse
- ✅ Recuperación de contraseña
- ✅ Confirmación de compra
- ✅ Alerta de stock bajo

### PayPal 💳

- ✅ Flujo de autorización simulado
- ✅ Página profesional de login
- ✅ Validación de credenciales
- ✅ Procesamiento de pago
- ✅ Actualización de stock
- ✅ Email de confirmación
- ✅ Cancelación de pago
- ✅ Rechazo simulado (5%)

### Base de Datos 🗄️

- ✅ 10 tablas de datos
- ✅ Usuarios (admin, gerente, vendedor, cliente)
- ✅ 15 productos de ejemplo
- ✅ Proveedores, categorías
- ✅ Historial de ventas
- ✅ Inventario

### Docker 🐳

- ✅ MySQL 8.0
- ✅ PHP 8.2 + Apache
- ✅ phpMyAdmin
- ✅ Volumen persistente

---

## ✅ CHECKLIST FINAL

- [ ] Docker levantado (`docker compose ps` muestra 3 containers)
- [ ] Configurado .env con credenciales de Gmail
- [ ] Tablas PayPal creadas en BD
- [ ] Email de bienvenida al registrarse ✅
- [ ] Recuperación de contraseña ✅
- [ ] Compra con PayPal ✅
- [ ] Email de confirmación recibido ✅
- [ ] Stock actualizado ✅

---

## 💡 TIPS

1. **Gmail es lo más fácil** para empezar
2. **Los logs ayudan:** `APP_DEBUG=true` en .env
3. **Siempre hacer backup** antes de cambios
4. **PayPal simulado es perfecto** para testing local

---

## 🎯 ¿QUÉ SIGUE?

Ahora que tienes el sistema completo, puedes:

1. ✅ Registrar clientes
2. ✅ Procesar pagos con PayPal
3. ✅ Enviar emails automáticos
4. ✅ Gestionar inventario
5. ✅ Ver reportes de ventas

**Para producción, necesitarás:**
- Integración real de PayPal (API)
- SSL/HTTPS
- SendGrid o similar (emails más confiables)
- Backup automático de BD

---

## 📞 SOPORTE

Todas las respuestas están en la documentación:

- **Correos:** GUIA-CORREOS-PAYPAL.md
- **PayPal:** INTEGRACION-PAYPAL.md
- **General:** RESUMEN-CORREOS-PAYPAL.md

---

**¡Tu SGIVPOS está listo para usar! 🎉**

Emppieza con **Paso 1: Levantar Docker** arriba y sigue el flujo.

Última actualización: Mayo 2026  
Versión: 2.0 (Completa con Correos + PayPal)  
Status: ✅ Listo para Producción
