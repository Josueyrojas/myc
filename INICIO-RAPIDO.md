# 🚀 GUÍA RÁPIDA DE INICIO - SGIVPOS

## ⚡ Iniciar en 3 Pasos

### 1️⃣ Levantar el proyecto
```bash
cd pos_php
docker-compose up -d
```

### 2️⃣ Esperar 1-2 minutos
Verifica que todo esté listo:
```bash
docker-compose ps
```
Todos los servicios deben estar "Up"

### 3️⃣ Abrir en el navegador
- **Aplicación**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081

---

## 👤 Usuarios de Prueba

| Usuario | Email | Contraseña | Acceso |
|---------|-------|------------|--------|
| **Administrador** | admin@pos.com | admin123 | Panel Admin |
| **Cliente** | cliente@pos.com | cliente123 | Tienda Online |

---

## 📂 Estructura del Proyecto

```
pos_php/
├── public/              # Archivos web
│   ├── index.php        # Login
│   ├── register.php     # Registro
│   ├── admin/           # Panel administración
│   │   ├── dashboard.php
│   │   ├── productos.php
│   │   └── reportes.php
│   └── tienda/          # Tienda clientes
│       ├── index.php
│       ├── carrito.php
│       ├── checkout.php
│       └── mis-compras.php
├── config/              # Configuración
├── database/            # SQL inicial
└── docker-compose.yml   # Docker
```

---

## 🛠️ Comandos Útiles

### Ver logs
```bash
docker-compose logs -f
```

### Reiniciar
```bash
docker-compose restart
```

### Detener
```bash
docker-compose down
```

### Resetear todo (¡CUIDADO! Borra la BD)
```bash
docker-compose down -v
docker-compose up -d
```

---

## 🌐 Funcionalidades por Rol

### 👨‍💼 **Administrador**
✅ Ver dashboard con métricas  
✅ Gestionar productos (CRUD completo)  
✅ Ver reportes de ventas  
✅ Gestionar proveedores  
✅ Acceso total al sistema  

### 🛒 **Cliente**
✅ Ver catálogo de productos  
✅ Buscar y filtrar productos  
✅ Agregar al carrito  
✅ Finalizar compra  
✅ Ver historial de compras  

---

## 🗄️ Base de Datos

**Tablas principales:**
- `usuarios` - Usuarios del sistema
- `productos` - Catálogo de productos  
- `ventas` - Registro de ventas
- `carrito` - Carrito de compras
- `categorias` - Categorías
- `proveedores` - Proveedores

**Acceso phpMyAdmin:**
- URL: http://localhost:8081
- Usuario: pos_user
- Contraseña: pos_password

---

## ❗ Solución de Problemas

### No puedo acceder a localhost:8080
```bash
# Verifica que los contenedores estén corriendo
docker-compose ps

# Revisa los logs
docker-compose logs web
```

### Error de conexión a BD
```bash
# Espera 1-2 minutos más (la BD tarda en iniciar)
docker-compose logs db

# Si persiste, reinicia
docker-compose restart
```

### Los cambios no se reflejan
- Refresca con **Ctrl + F5** (hard refresh)
- Los archivos PHP se actualizan automáticamente

---

## 📝 Flujo de Uso

### Como Cliente:
1. Registrarse en `/register.php`
2. Iniciar sesión
3. Navegar productos
4. Agregar al carrito
5. Finalizar compra
6. Ver historial en "Mis Compras"

### Como Admin:
1. Iniciar sesión con admin@pos.com
2. Ver dashboard
3. Agregar productos en "Productos"
4. Ver reportes de ventas
5. Gestionar proveedores

---

## 🔐 Seguridad

**⚠️ IMPORTANTE:** Este es un proyecto de demostración.

Para producción:
- [ ] Cambiar contraseñas de BD
- [ ] Usar HTTPS
- [ ] Implementar CSRF tokens
- [ ] Validar todas las entradas
- [ ] Configurar permisos de archivos

---

## 📞 Ayuda

Para más detalles, consulta el **README.md** completo.

**¡Listo para usar! 🎉**
