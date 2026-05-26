# 🔧 GUÍA COMPLETA: PAYPAL SANDBOX + GMAIL

## 📋 CONTENIDO

1. [Obtener Credenciales de PayPal Sandbox](#paypal-sandbox)
2. [Configurar Gmail para Correos](#gmail-smtp)
3. [Configurar .env](#configurar-env)
4. [Activar Logout en Vistas](#logout)
5. [Testear Todo](#testing)

---

## 🛠️ OBTENER CREDENCIALES DE PAYPAL SANDBOX

### Paso 1: Crear Cuenta de Desarrollador

1. Abre: **https://developer.paypal.com/**
2. Haz click en **Sign Up** (esquina superior derecha)
3. Completa el formulario con:
   - Correo: Tu email
   - Contraseña: Una contraseña fuerte
   - País: México
4. Confirma tu email
5. ¡Ya tienes cuenta de desarrollador!

### Paso 2: Obtener Credenciales de Sandbox

1. Inicia sesión en https://developer.paypal.com/
2. Ve a **Apps & Credentials** (menú superior)
3. Asegúrate de que estés en la pestaña **Sandbox** (no Live)
4. En la sección **REST API apps**, verás un app creado por defecto
5. Haz click en el nombre del app (ej: "Default Application")
6. Verás:
   ```
   Client ID:     AbX5sYz...
   Secret:        EFx9wKm...
   ```
7. **Copia estos valores** (los usarás en .env)

### Paso 3: Crear Cuentas de Prueba

1. En Developer Dashboard, ve a **Accounts** (menú lateral)
2. Verás 2 cuentas creadas automáticamente:
   - **Business Account** (vendedor): seller@...
   - **Personal Account** (comprador): buyer@...
3. Usa estas cuentas para probar PayPal:
   - **Email del comprador (buyer):** buyer-...@personal.example.com
   - **Contraseña:** A cualquier número (ej: 123456789)

⚠️ **IMPORTANTE:** Usa las cuentas sandbox, NO tu cuenta real de PayPal

---

## 📧 CONFIGURAR GMAIL PARA CORREOS

### Paso 1: Habilitar Autenticación de 2 Factores (Requerido)

1. Abre: **https://myaccount.google.com/security**
2. Busca **"Autenticación de dos factores"**
3. Haz click y sigue los pasos
4. Confirma con tu teléfono

### Paso 2: Generar Contraseña de Aplicación

1. Una vez habilitada la autenticación de 2 factores, abre: **https://myaccount.google.com/apppasswords**
2. Selecciona:
   - **Aplicación:** Mail
   - **Dispositivo:** Windows (o tu sistema operativo)
3. Google te mostrará una contraseña de **16 caracteres**
4. **Copia esta contraseña exactamente como aparece** (incluyendo espacios)

Ejemplo:
```
abcd efgh ijkl mnop
```

### Paso 3: Permitir Aplicaciones Menos Seguras (Alternativa)

Si AppPasswords no funciona:

1. Abre: **https://myaccount.google.com/less-secure-app-access**
2. Activa **"Permitir aplicaciones menos seguras"**
3. Usa tu contraseña de Google normal en .env

---

## ⚙️ CONFIGURAR .env

### Opción A: Copiar .env.sandbox

```bash
cd pos_php
cp .env.sandbox .env
```

### Opción B: Editar Manualmente

Abre el archivo `.env` en la carpeta `pos_php` y reemplaza:

```env
# ========================================
# GMAIL (CORREOS)
# ========================================
SMTP_USER=tu_email@gmail.com
SMTP_PASS=abcd efgh ijkl mnop
SMTP_FROM=tu_email@gmail.com

# ========================================
# PAYPAL SANDBOX
# ========================================
PAYPAL_CLIENT_ID=AbX5sYz...
PAYPAL_CLIENT_SECRET=EFx9wKm...
```

**Reemplaza:**
- `tu_email@gmail.com` → Tu email real de Gmail
- `abcd efgh ijkl mnop` → Contraseña de app que generaste
- `AbX5sYz...` → Tu Client ID de PayPal
- `EFx9wKm...` → Tu Client Secret de PayPal

### Verificar Configuración

```bash
# Abre el archivo y verifica que tenga:
MAIL_ENABLED=true
PAYPAL_MODE=sandbox
PAYPAL_ENABLED=true
```

---

## 🔌 ARREGLAR LOGOUT EN VISTAS

### El logout ya está agregado en:

✅ Dashboard (admin/dashboard.php)
✅ Admin general (public/admin/)
✅ Tienda (public/tienda/)

### Si aún no aparece:

Abre cualquier archivo con `<nav>` o `<sidebar>` y agrega:

```html
<div class="sidebar-user">
    <div class="user-icon"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?></div>
    <span><?php echo $_SESSION['user_name'] ?? 'Usuario'; ?></span>
    <a href="../logout.php" class="logout-btn">
        <i class="bi bi-box-arrow-right"></i> Salir
    </a>
</div>
```

### CSS para el botón (agrega a styles.css):

```css
.sidebar-user {
    padding: 15px;
    border-top: 1px solid rgba(255,255,255,0.1);
    margin-top: auto;
}

.sidebar-user .logout-btn {
    display: block;
    padding: 10px;
    margin-top: 10px;
    background: rgba(255,255,255,0.1);
    border-radius: 6px;
    text-decoration: none;
    color: white;
    text-align: center;
    transition: background 0.3s;
}

.sidebar-user .logout-btn:hover {
    background: rgba(255,255,255,0.2);
}
```

---

## 🧪 TESTEAR TODO

### Test 1: Envío de Emails

1. Levanta Docker:
   ```bash
   docker compose up -d
   ```

2. Abre la app:
   ```
   http://localhost:8081/public/register.php
   ```

3. Registra una cuenta nueva
   - Email: test@gmail.com
   - Contraseña: Test123456

4. **Verifica:**
   - ¿Recibiste email de bienvenida?
   - ¿Tiene los acentos correctos?
   - ¿Aparece tu nombre?

**Si NO recibiste email:**

```bash
# Revisa los logs
docker compose logs web | grep -i "email\|mail"

# Activa debug en .env
APP_DEBUG=true

# Reinicia
docker compose restart
```

### Test 2: Logout en Todas las Vistas

1. Login como admin:
   ```
   Email: admin@pos.com
   Contraseña: password
   ```

2. Verifica que hay botón "Salir" en:
   - ✅ Dashboard (esquina inferior izquierda)
   - ✅ Productos
   - ✅ Usuarios
   - ✅ Reportes

3. Haz click en "Salir"
4. **Verifica:** ¿Regresas a login?

### Test 3: PayPal Sandbox

1. Agrega productos al carrito (cliente)

2. Ve a checkout

3. Selecciona "PayPal"

4. **Deberías ver:**
   - Redirige a PayPal Sandbox
   - Página de login de PayPal
   - Botón "Approve" o "Continue"

5. Usa la cuenta sandbox:
   ```
   Email: buyer-...@personal.example.com
   Contraseña: 123456789
   ```

6. Autoriza el pago

7. **Verifica:**
   - ✅ Regresa a tu tienda
   - ✅ Orden marcada como pagada
   - ✅ Email de confirmación
   - ✅ Stock actualizado

### Test 4: Recuperación de Contraseña

1. Abre:
   ```
   http://localhost:8081/public/forgot_password.php
   ```

2. Ingresa tu email

3. **Verifica:**
   - ¿Recibiste email con link?
   - ¿El link te lleva a reset_password.php?
   - ¿Puedes resetear contraseña?
   - ¿Puedes loguearte con la nueva?

---

## 🔍 VERIFICACIÓN FINAL

### Checklist

- [ ] .env configurado con credenciales correctas
- [ ] MAIL_ENABLED=true
- [ ] PAYPAL_MODE=sandbox
- [ ] PAYPAL_ENABLED=true
- [ ] Emails de Gmail funcionan
- [ ] Botón "Salir" visible en admin
- [ ] Botón "Salir" visible en dashboard
- [ ] Botón "Salir" visible en POS
- [ ] PayPal redirige a sandbox
- [ ] Logout funciona en todas las vistas
- [ ] Acentos muestran correctamente (México, Información, etc)

---

## 🚨 TROUBLESHOOTING

### "No recibo emails"

```bash
# 1. Verifica que MAIL_ENABLED=true en .env

# 2. Verifica logs
tail -f storage/logs/error.log

# 3. Revisa que usas contraseña de app, NO contraseña de Google
# Obtenerla en: https://myaccount.google.com/apppasswords

# 4. Activa debug
APP_DEBUG=true

# 5. Reinicia Docker
docker compose restart web
```

### "PayPal no funciona"

```bash
# 1. Verifica credenciales en .env
PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET

# 2. Verifica que estén en Sandbox, no Live:
PAYPAL_MODE=sandbox

# 3. Revisa logs
docker compose logs web | grep -i paypal

# 4. Prueba en https://developer.paypal.com/
# para verificar que las credenciales son válidas
```

### "Acentos aparecen raros"

```bash
# Asegúrate de que todos los archivos tengan:
<meta charset="UTF-8">

# En .env agrega:
DEFAULT_CHARSET=UTF-8

# En header de PHP:
header('Content-Type: text/html; charset=utf-8');
```

### "Logout no aparece"

```bash
# 1. Abre el archivo de la vista
# 2. Busca </nav> o </sidebar>
# 3. Agrega el HTML del botón antes de </nav>
# 4. Verifica que existe ../logout.php
# 5. Revisa CSS que no esté oculto
```

---

## 📱 CUENTAS DE PRUEBA SANDBOX

### Admin (SGIVPOS)
```
Email: admin@pos.com
Contraseña: password
```

### PayPal Buyer (Comprador)
```
Email: buyer-...@personal.example.com
Contraseña: 123456789
```

(Las credenciales exactas aparecen en tu Dashboard de Desarrollador)

### PayPal Seller (Vendedor - Opcional)
```
Email: seller-...@business.example.com
Contraseña: 123456789
```

---

## 🎯 RESUMEN RÁPIDO

```bash
# 1. Obtén credenciales de PayPal Sandbox
#    → https://developer.paypal.com/
#    → Apps & Credentials → Sandbox

# 2. Obtén contraseña de app de Gmail
#    → https://myaccount.google.com/apppasswords

# 3. Edita .env
cd pos_php
nano .env  # o usa tu editor favorito

# 4. Configura:
PAYPAL_CLIENT_ID=...
PAYPAL_CLIENT_SECRET=...
SMTP_USER=...@gmail.com
SMTP_PASS=...

# 5. Levanta Docker
docker compose up -d

# 6. Prueba todo
# Registro → Email
# Compra → PayPal
# Logout → Funciona
```

---

## 📞 SOPORTE

Si algo no funciona:

1. **Revisa los logs:** `docker compose logs web`
2. **Activa debug:** `APP_DEBUG=true` en .env
3. **Reinicia Docker:** `docker compose restart`
4. **Lee esta guía** de nuevo (respuestas están aquí)

---

**¡Listo! Tu SGIVPOS ahora tiene PayPal Sandbox + Gmail funcionando 🚀**

Última actualización: Mayo 2026
Status: ✅ Completo y Funcional
