# 📧 CONFIGURACIÓN DE CORREOS Y 💳 PAGOS PAYPAL

## 📋 TABLA DE CONTENIDOS

1. [Configuración SMTP (Gmail)](#configuración-smtp-gmail)
2. [Configuración SMTP (Outlook)](#configuración-smtp-outlook)
3. [Archivo .env](#archivo-env)
4. [PayPal Simulado](#paypal-simulado)
5. [Testing](#testing)

---

## 🔧 Configuración SMTP (Gmail)

### Paso 1: Crear Contraseña de Aplicación

1. Abre: https://myaccount.google.com/apppasswords
2. Selecciona:
   - **Aplicación:** Mail
   - **Dispositivo:** Windows Computer (o tu dispositivo)
3. Google te genera una contraseña de 16 caracteres
4. **Copia esa contraseña** (sin espacios)

### Paso 2: Configurar el archivo `.env`

Crea un archivo llamado `.env` en la carpeta raíz de `pos_php`:

```bash
# Ejemplo: pos_php/.env
```

Contenido:

```env
# ========================================
# CONFIGURACIÓN SMTP - GMAIL
# ========================================
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=tu.email@gmail.com
SMTP_PASS=abcd efgh ijkl mnop
SMTP_FROM=tu.email@gmail.com
SMTP_FROM_NAME=MyC El Puente
MAIL_ENABLED=true
APP_DEBUG=false

# ========================================
# CONFIGURACIÓN DE LA APP
# ========================================
APP_URL=http://localhost:8081
APP_NAME=SGIVPOS
```

### ⚠️ IMPORTANTE - Seguridad

- ❌ **NUNCA** compartir el `.env` en repositorios públicos
- ✅ Agregar `.env` a `.gitignore`
- ✅ Cambiar credenciales en producción

---

## 🔧 Configuración SMTP (Outlook)

Si prefieres usar Outlook/Hotmail:

```env
SMTP_HOST=smtp-mail.outlook.com
SMTP_PORT=587
SMTP_USER=tu.email@outlook.com
SMTP_PASS=tu_contraseña_outlook
SMTP_FROM=tu.email@outlook.com
SMTP_FROM_NAME=MyC El Puente
MAIL_ENABLED=true
APP_DEBUG=false
```

---

## 🔧 Configuración SMTP (SendGrid - Recomendado para Producción)

SendGrid es más confiable en producción:

1. Crear cuenta: https://sendgrid.com
2. Obtener API Key
3. Configurar `.env`:

```env
SMTP_HOST=smtp.sendgrid.net
SMTP_PORT=587
SMTP_USER=apikey
SMTP_PASS=SG.tu_api_key_aqui
SMTP_FROM=noreply@tuempresa.com
SMTP_FROM_NAME=MyC El Puente
MAIL_ENABLED=true
APP_DEBUG=false
```

---

## 📄 Archivo .env

### Estructura Completa

```env
# ========================================
# BASE DE DATOS
# ========================================
DB_HOST=db
DB_PORT=3306
DB_NAME=pos_database
DB_USER=pos_user
DB_PASS=pos_password

# ========================================
# CORREOS ELECTRÓNICOS (SMTP)
# ========================================
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=tu.email@gmail.com
SMTP_PASS=tu_contraseña_app
SMTP_FROM=tu.email@gmail.com
SMTP_FROM_NAME=MyC El Puente
MAIL_ENABLED=true
MAIL_QUEUE=false

# ========================================
# APLICACIÓN
# ========================================
APP_URL=http://localhost:8081
APP_NAME=SGIVPOS
APP_DEBUG=false
APP_ENV=development

# ========================================
# SEGURIDAD
# ========================================
JWT_SECRET=tu_secreto_jwt_muy_seguro
ENCRYPT_KEY=tu_clave_encriptacion_32_caracteres

# ========================================
# PAYPAL (Simulado)
# ========================================
PAYPAL_MODE=sandbox
PAYPAL_ENABLED=true
PAYPAL_CURRENCY=USD

# ========================================
# OTROS SERVICIOS
# ========================================
TIMEZONE=America/Mexico_City
LOG_LEVEL=info
```

---

## 💳 PayPal Simulado

### ¿Cómo Funciona?

1. **Usuario selecciona PayPal** en checkout
2. **Redirige a página simulada** de PayPal
3. **Usuario "autoriza" el pago** (con datos de demo)
4. **Regresa a tu tienda** con confirmación
5. **Se genera ticket** y se envía correo

### Credenciales de Prueba (Demo)

```
Email:    demo@paypal.com
Password: demo123
```

### Archivos Incluidos

#### 1. `paypal_gateway.php`
- Clase `PayPalSimulator`
- Gestiona flujo de pago
- Valida transacciones

#### 2. `paypal_login.php`
- Interfaz simulada de PayPal
- Página donde "autoriza" el usuario
- Validación de credenciales

#### 3. `paypal_return.php`
- Procesa respuesta de PayPal
- Actualiza estado de orden
- Envía confirmación por email

### Flujo Completo

```
┌─────────────────────┐
│  Checkout (Carrito) │
└──────────┬──────────┘
           │
           ▼
┌─────────────────────┐
│ Selecciona PayPal   │
└──────────┬──────────┘
           │
           ▼
┌─────────────────────┐
│ paypal_login.php    │
│ (Autoriza pago)     │
└──────────┬──────────┘
           │
           ▼
┌─────────────────────┐
│ paypal_return.php   │
│ (Procesa respuesta) │
└──────────┬──────────┘
           │
           ▼
┌─────────────────────┐
│ Orden Confirmada    │
│ Email enviado       │
└─────────────────────┘
```

---

## 📨 Funcionalidades de Email

### 1. Bienvenida al Registrarse

- **Cuándo:** Usuario crea cuenta
- **Archivo:** `register_process.php`
- **Contiene:** Datos de la cuenta, instrucciones

### 2. Recuperación de Contraseña

- **Cuándo:** Usuario olvida contraseña
- **Archivo:** `forgot_password_process.php`
- **Contiene:** Link de reseteo (válido 1 hora)

### 3. Confirmación de Compra

- **Cuándo:** Compra completada
- **Archivo:** `checkout.php` / `paypal_return.php`
- **Contiene:** Detalles de orden, productos, total

### 4. Alerta de Stock Bajo

- **Cuándo:** Producto baja de stock mínimo
- **Archivo:** `includes/stock_alert.php`
- **Destinatario:** Administrador

---

## 🧪 Testing

### Test 1: Envío de Email de Bienvenida

1. Abre: http://localhost:8081/public/register.php
2. Registra una cuenta nueva
3. **Verifica:** Revisa el correo en tu bandeja

**Qué buscar:**
- ✅ Email recibido
- ✅ Contiene tu nombre
- ✅ Link a login funciona
- ✅ Formato correcto

### Test 2: Recuperación de Contraseña

1. Abre: http://localhost:8081/public/forgot_password.php
2. Ingresa tu email
3. Abre el link del correo
4. Crea nueva contraseña
5. **Verifica:** Puedes loguearte con la nueva contraseña

**Qué buscar:**
- ✅ Email de recuperación recibido
- ✅ Link funciona
- ✅ Link expira después de 1 hora
- ✅ Nueva contraseña funciona

### Test 3: Compra con Efectivo/Tarjeta

1. Registrate e inicia sesión como **cliente**
2. Agrega productos al carrito
3. Selecciona "Efectivo" o "Tarjeta"
4. Completa compra
5. **Verifica:** Email de confirmación recibido

**Qué buscar:**
- ✅ Email de confirmación
- ✅ Contiene detalles de compra
- ✅ Total correcto
- ✅ Folio de venta

### Test 4: Pago con PayPal

1. Registrate e inicia sesión como **cliente**
2. Agrega productos al carrito
3. Selecciona "PayPal"
4. **Aquí ocurre la magia:**
   - Redirige a página simulada de PayPal
   - Ingresa credenciales de demo
   - Autoriza el pago
   - Regresa a la tienda
5. **Verifica:**
   - ✅ Orden marcada como pagada
   - ✅ Email de confirmación
   - ✅ Stock actualizado
   - ✅ Historial de compras actualizado

---

## 🔍 Solución de Problemas

### "No recibo emails"

**Solución 1: Verificar `.env`**
```bash
# Asegúrate de que el archivo .env existe en la raíz
ls -la pos_php/.env
```

**Solución 2: Verificar configuración SMTP**
```bash
# Si usas Gmail, verifica:
# 1. Email es correcto
# 2. Usas contraseña de aplicación (no contraseña de Google)
# 3. Activaste "Permitir aplicaciones menos seguras"
```

**Solución 3: Ver logs**
```php
// En config/email.php, cambia:
'debug' => true,  // Muestra detalles de SMTP

// Luego revisa los logs en storage/logs/
```

### "Error de conexión SMTP"

```bash
# Verifica que puedes conectar a SMTP:
telnet smtp.gmail.com 587

# Si no funciona:
# 1. Verifica firewall
# 2. Intenta puerto 465 (SSL) en lugar de 587
```

### "PayPal no redirige"

```bash
# Verifica que los archivos existen:
ls -la pos_php/public/payment/paypal_*.php

# Si no existen, copialos:
cp paypal_*.php pos_php/public/payment/
```

---

## 📊 Logs y Debugging

### Ver Logs de Email

```bash
# Los logs se guardan en:
cat pos_php/storage/logs/email.log

# O en las carpetas del sistema:
cat pos_php/storage/logs/error.log
```

### Activar Debug Mode

En `.env`:
```env
APP_DEBUG=true
```

En `config/email.php`, el debug mostrará SMTP responses.

---

## 🚀 Pasos Finales

### Checklist de Implementación

- [ ] Crear archivo `.env` con SMTP de Gmail/Outlook
- [ ] Probar envío de email (registro)
- [ ] Probar recuperación de contraseña
- [ ] Probar compra con Efectivo
- [ ] Probar compra con PayPal simulado
- [ ] Verificar que emails se reciben correctamente
- [ ] Revisar que attachments funcionan (si aplica)

### Para Producción

- [ ] Cambiar a SendGrid (más confiable)
- [ ] Usar HTTPS (certificado SSL)
- [ ] Cambiar credenciales de prueba
- [ ] Integración real de PayPal (si aplica)
- [ ] Backup automático de base de datos
- [ ] Monitoreo de logs

---

## 📞 Soporte

Si tienes problemas:

1. **Revisa los logs:** `storage/logs/`
2. **Activa DEBUG:** En `.env` `APP_DEBUG=true`
3. **Prueba SMTP:** Verifica que las credenciales son correctas
4. **Reinicia Docker:** `docker compose restart`

---

**¡Listo para enviar correos y procesar pagos! 🎉**
