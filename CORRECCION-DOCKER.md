# 🔧 GUÍA DE CORRECCIÓN - SGIVPOS Docker Setup

## ❌ PROBLEMA IDENTIFICADO

El archivo `init.sql` está en `app/database/init.sql`, pero el `docker-compose.yml` **NO lo estaba montando** correctamente. Por eso la tabla `productos` no existía.

---

## ✅ SOLUCIÓN IMPLEMENTADA

Se han creado 2 archivos nuevos:

### 1. **Dockerfile.mysql** (NUEVO)
Dockerfile personalizado que copia el `init.sql` durante la construcción de la imagen MySQL.

### 2. **docker-compose.yml** (ACTUALIZADO)
Configuración mejorada que:
- Usa el `Dockerfile.mysql` personalizado
- Monta correctamente el volumen de datos
- Incluye health check para verificar que MySQL está listo
- Soporta OneDrive sin problemas de rutas

---

## 🚀 INSTRUCCIONES PASO A PASO

### **PASO 1: Actualizar tu Proyecto**

Reemplaza estos archivos en tu carpeta `pos_php`:
```
pos_php/
├── docker-compose.yml      ← REEMPLAZAR
├── Dockerfile.mysql        ← NUEVO (agregar)
└── app/
    └── database/
        └── init.sql        ← (Ya existe)
```

### **PASO 2: Detener y Limpiar Docker**

```bash
cd C:\Users\josue\OneDrive\Documentos\Final_web\pos_php

# Detener todos los contenedores y eliminar volúmenes
docker compose down -v
```

### **PASO 3: Reconstruir y Levantar**

```bash
# Construir la imagen MySQL personalizada y levantar todos los servicios
docker compose up -d --build
```

**Espera a que veas esto:**
```
✔ Network pos_network Created
✔ Volume pos_data Created
✔ Container pos_db Started
✔ Container pos_web Started
✔ Container pos_phpmyadmin Started
```

### **PASO 4: Verificar que la Base de Datos Está Inicializada**

Abre **http://localhost:8082** en tu navegador:
- **Usuario**: `pos_user`
- **Contraseña**: `pos_password`

**Verifica que veas estas tablas:**
- ✅ roles
- ✅ usuarios
- ✅ categorias
- ✅ productos
- ✅ proveedores
- ✅ ventas
- ✅ detalles_venta
- ✅ carrito
- ✅ movimientos_inventario
- ✅ password_resets

### **PASO 5: Probar la Aplicación**

Abre **http://localhost:8081** e intenta hacer login con:

**Administrador:**
- Email: `admin@pos.com`
- Contraseña: `password`

**Gerente:**
- Email: `gerente@pos.com`
- Contraseña: `password`

**Vendedor:**
- Email: `vendedor@pos.com`
- Contraseña: `password`

**Cliente:**
- Email: `cliente@pos.com`
- Contraseña: `password`

---

## 📁 ESTRUCTURA CORRECTA

Tu proyecto debe tener esta estructura:

```
pos_php/
├── app/
│   ├── config/
│   ├── database/
│   │   └── init.sql              ← Aquí está el SQL
│   ├── includes/
│   └── ...
├── docker-compose.yml            ← ACTUALIZADO
├── Dockerfile.mysql              ← NUEVO
├── index.php
├── public/
├── config/
├── database/
└── ...
```

---

## 🔍 ¿QUÉ HACE CADA ARCHIVO?

### **Dockerfile.mysql**
```dockerfile
FROM mysql:8.0
COPY app/database/init.sql /docker-entrypoint-initdb.d/
RUN chmod +x /docker-entrypoint-initdb.d/init.sql
EXPOSE 3306
```

**Función:**
1. Comienza con la imagen oficial de MySQL 8.0
2. **Copia** el `init.sql` al directorio de inicialización de Docker
3. Da permisos de ejecución
4. Expone el puerto 3306

**Ventaja:** El SQL se ejecuta automáticamente cuando el contenedor inicia por primera vez.

### **docker-compose.yml (cambios clave)**

```yaml
db:
  build:
    context: .
    dockerfile: Dockerfile.mysql   # ← Usa el Dockerfile personalizado
  # ... resto igual ...
  healthcheck:
    test: ["CMD", "mysqladmin", "ping", "-h", "localhost"]  # ← Verifica que MySQL está listo
```

---

## ⚠️ SOLUCIÓN DE PROBLEMAS

### **Error: "Build failed"**
```bash
# Verifica que Dockerfile.mysql existe
ls -la Dockerfile.mysql

# Reconstruye sin caché
docker compose down -v
docker compose up -d --build
```

### **Error: "Table 'pos_database.productos' doesn't exist"**
```bash
# Verifica los logs del contenedor DB
docker compose logs db

# Si aún no funciona, ejecuta manualmente en phpMyAdmin:
# Ve a http://localhost:8082
# Selecciona la BD pos_database
# Ve a SQL y copia todo el contenido de app/database/init.sql
# Ejecuta
```

### **Error: "Connection refused" en la aplicación**
```bash
# Verifica que el contenedor db está listo
docker compose logs db | grep "ready for connections"

# Si no está listo, espera un poco más (puede tardar 30-60s)
```

---

## 🎯 PRÓXIMOS PASOS

Una vez que todo funcione:

1. ✅ Verifica el login en http://localhost:8081
2. ✅ Navega por el panel de admin
3. ✅ Prueba agregar productos
4. ✅ Realiza una venta de prueba
5. ✅ Revisa los reportes

---

## 📝 COMANDOS ÚTILES

```bash
# Ver logs en tiempo real
docker compose logs -f

# Ver solo logs de la BD
docker compose logs -f db

# Ver solo logs de la web
docker compose logs -f web

# Entrar a MySQL CLI
docker exec -it pos_db mysql -u pos_user -ppos_password pos_database

# Entrar a bash del contenedor web
docker exec -it pos_web bash

# Reiniciar solo la BD
docker compose restart db

# Detener sin eliminar datos
docker compose stop

# Reiniciar desde cero (BORRA TODOS LOS DATOS)
docker compose down -v && docker compose up -d --build
```

---

## ✨ VERIFICACIÓN FINAL

Ejecuta esto para verificar que todo está funcionando:

```bash
# 1. Verifica los contenedores
docker compose ps
# Deberías ver 3 contenedores: pos_web, pos_db, pos_phpmyadmin (todos con STATUS "Up")

# 2. Verifica la conexión a BD
docker exec -it pos_db mysql -u pos_user -ppos_password -e "USE pos_database; SHOW TABLES;"
# Deberías ver todas las tablas listadas

# 3. Verifica que hay usuarios
docker exec -it pos_db mysql -u pos_user -ppos_password -e "USE pos_database; SELECT email, nombre FROM usuarios;"
# Deberías ver: admin@pos.com, gerente@pos.com, vendedor@pos.com, cliente@pos.com
```

---

**¡Si todo sale bien, tu SGIVPOS está listo para funcionar! 🎉**

¿Tienes algún problema? Cuéntame y lo resolvemos juntos.
