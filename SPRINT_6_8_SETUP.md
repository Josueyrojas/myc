# 📧 Sprint 6 + Sprint 8 — Correos y Despliegue

## 🆕 Lo que se agregó en este parche

### Nuevos archivos
- `config/email.php` — configuración SMTP con soporte de variables de entorno
- `includes/email_helper.php` — wrapper de PHPMailer + plantilla HTML profesional
- `includes/stock_alert.php` — alertas automáticas de stock bajo a admins
- `public/forgot_password.php` — formulario para solicitar recuperación
- `public/forgot_password_process.php` — generación de token + envío de correo
- `public/reset_password.php` — formulario para nueva contraseña con token
- `public/reset_password_process.php` — validación y actualización
- `database/password_resets.sql` — migración SQL (también añadida a `init.sql`)
- `.env.example` — plantilla de variables de entorno

### Archivos modificados
- `config/database.php` — soporte de variables de entorno (deploy)
- `database/init.sql` — incluye tabla `password_resets`
- `public/login.php` — link "¿Olvidaste tu contraseña?" + mensaje de reseteo exitoso
- `public/register_process.php` — envía correo de bienvenida al cliente
- `public/admin/usuario_agregar.php` — envía correo con credenciales al empleado
- `public/admin/procesar_venta.php` — alerta stock bajo tras venta POS
- `public/tienda/checkout.php` — ticket digital + alerta stock tras compra online

### Archivos que TÚ debes agregar manualmente
- `lib/PHPMailer/src/` — descargar de https://github.com/PHPMailer/PHPMailer/releases

---

## 📦 PASO 1 — Instalar PHPMailer

Tu proyecto no usa Composer, así que lo metemos manual (igual que FPDF):

1. Descarga la última release: https://github.com/PHPMailer/PHPMailer/releases
2. Extrae el ZIP
3. Toma **solo la carpeta `src/`** (con los archivos `PHPMailer.php`, `SMTP.php`, `Exception.php`, etc.)
4. Pégala en tu proyecto en: `pos_php/lib/PHPMailer/src/`

Estructura final:
```
pos_php/
└── lib/
    ├── fpdf/              ← ya lo tenías
    └── PHPMailer/
        └── src/
            ├── PHPMailer.php
            ├── SMTP.php
            ├── Exception.php
            └── ... (otros)
```

---

## 🔐 PASO 2 — Crear App Password de Gmail

1. Activa la verificación en 2 pasos en tu cuenta de Google (obligatorio)
2. Ve a https://myaccount.google.com/apppasswords
3. Crea una nueva con nombre "SGIVPOS"
4. Te dará una contraseña de 16 caracteres tipo `waae lvho vqqu ngym`
5. **Guárdala** — la usaremos en el siguiente paso

> ⚠️ Para Sprint 8 vas a borrar este App Password al final y tomar captura.

---

## ⚙️ PASO 3 — Configurar variables de entorno

1. Copia `.env.example` a `.env`:
   ```bash
   cp .env.example .env
   ```

2. Edita `.env` con tus datos reales:
   ```env
   SMTP_USER=tucorreo@gmail.com
   SMTP_PASS=abcdefghijklmnop      # <-- el App Password de 16 chars (sin espacios)
   SMTP_FROM=tucorreo@gmail.com
   APP_URL=http://localhost:8081   # cambiar al deployar
   ```

3. **NUNCA subas `.env` a Git.** Agrega `.env` a tu `.gitignore`.

---

## 🗃️ PASO 4 — Crear tabla password_resets

Si tu BD ya estaba creada, ejecuta el SQL adicional en phpMyAdmin (`http://localhost:8082`):

```sql
USE pos_database;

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
```

Si recreas la BD desde cero con `init.sql`, ya viene incluida.

---

## ✅ PASO 5 — Probar localmente

1. `docker compose up -d`
2. Abre http://localhost:8081/public/login.php
3. Click en "¿Olvidaste tu contraseña?"
4. Ingresa un correo registrado → revisa tu bandeja

**Casos a probar:**
- ✅ Recuperación de contraseña
- ✅ Registro de cliente nuevo (recibe correo de bienvenida)
- ✅ Admin crea empleado (le llega correo con credenciales)
- ✅ Cliente hace compra (recibe ticket digital)
- ✅ Venta deja stock bajo (admin recibe alerta)

---

# 🌐 Sprint 8 — Despliegue en internet

## Opción recomendada: InfinityFree (gratis)

### A. Crear hosting
1. Regístrate en https://infinityfree.com (gratis, sin tarjeta)
2. Crea cuenta → elige subdominio tipo `sgivpos.infinityfreeapp.com`
3. Espera ~5 min al aprovisionamiento

### B. Crear base de datos
1. Panel → **MySQL Databases** → crear nueva
2. Anota: host, usuario, contraseña, nombre BD
3. Abre **phpMyAdmin** desde el panel
4. Importa tu archivo `database/init.sql`

### C. Subir archivos por FTP (FileZilla)
1. Datos FTP en el panel de InfinityFree
2. **El contenido de `public/` va dentro de `htdocs/`** (la carpeta pública del host)
3. Las carpetas `config/`, `includes/`, `lib/`, `database/` van **al mismo nivel que `htdocs/`** (un nivel arriba, fuera del público)

Estructura en el servidor:
```
htdocs/                     ← lo que ve internet
  index.php
  login.php
  forgot_password.php
  ...
  admin/
  tienda/
  css/
config/                     ← privado, fuera de htdocs
includes/
lib/
database/
.env                        ← ¡importante mantenerlo fuera de htdocs!
```

> **Nota:** Si tu hosting solo permite subir todo dentro de `htdocs/`, puedes ponerlo todo ahí, pero asegúrate de que `.env` tenga permisos restrictivos (644) y agrega un `.htaccess` que bloquee acceso directo a `config/` y `.env`.

### D. Configurar `.env` en producción
Sube un `.env` con datos reales:
```env
DB_HOST=sqlXXX.infinityfree.com
DB_NAME=epiz_XXXX_sgivpos
DB_USER=epiz_XXXX
DB_PASS=tu_password_db

SMTP_USER=tucorreo@gmail.com
SMTP_PASS=abcdefghijklmnop
SMTP_FROM=tucorreo@gmail.com

APP_URL=https://sgivpos.infinityfreeapp.com
MAIL_ENABLED=true
```

### E. Probar todo
- ✅ Acceso público a la tienda
- ✅ Login admin / cliente
- ✅ Registrar usuario nuevo (debe llegar correo)
- ✅ Recuperar contraseña (debe llegar correo)
- ✅ Hacer una compra (debe llegar ticket)

---

## 🔐 PASO FINAL Sprint 8 — Borrar tokens de Gmail

Una vez que entregues evidencias, **borra el App Password**:

1. Ve a https://myaccount.google.com/apppasswords
2. Encuentra "SGIVPOS"
3. Click en 🗑️ **Eliminar**
4. Confirma

### 📸 La captura que tienes que entregar
Toma screenshot **DESPUÉS de borrar**, mostrando:
- URL en la barra: `myaccount.google.com/apppasswords`
- La lista de App Passwords sin "SGIVPOS"
- Idealmente con el mensaje "Se eliminó la contraseña de aplicación"

> ⚠️ **Importante:** Una vez borres el token, los correos dejarán de funcionar en producción. Esto es por seguridad: las credenciales NO deben quedar expuestas en código en un servidor público. El profesor pide esta captura como evidencia de buenas prácticas.

---

## 📋 Checklist final Sprint 8

- [ ] PHPMailer instalado en `lib/PHPMailer/src/`
- [ ] App Password de Gmail creado
- [ ] `.env` configurado con credenciales reales
- [ ] Tabla `password_resets` creada en BD
- [ ] App funciona localmente
- [ ] App desplegada en InfinityFree (u otro)
- [ ] URL pública accesible
- [ ] Captura de la URL funcionando
- [ ] **Captura del App Password BORRADO** ← clave
- [ ] Entregar URL + capturas

---

¿Dudas? Mensaje 💬
