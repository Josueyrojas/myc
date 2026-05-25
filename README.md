# 🛒 Sistema de Gestión de Inventario y Punto de Venta (SGIVPOS)
## Versión PHP con MySQL y Docker

Sistema completo de gestión de inventario, punto de venta y tienda en línea desarrollado en **PHP puro** con **MySQL** y **Docker**.

---

## 📋 Características

### Para Administradores:
- ✅ Dashboard con métricas en tiempo real
- ✅ Gestión completa de productos (CRUD)
- ✅ Control de inventario
- ✅ Gestión de proveedores
- ✅ Reportes de ventas
- ✅ Punto de venta (POS)
- ✅ Sistema de usuarios y roles

### Para Clientes:
- ✅ Tienda en línea
- ✅ Carrito de compras
- ✅ Catálogo de productos
- ✅ Historial de compras
- ✅ Búsqueda y filtros

---

## 🚀 Requisitos

- Docker
- Docker Compose
- Navegador web moderno

---

## 📦 Instalación

### 1. Clonar o descargar el proyecto

```bash
cd pos_php
```

### 2. Levantar los contenedores con Docker

```bash
docker-compose up -d
```

Esto creará 3 contenedores:
- **web**: Servidor Apache con PHP 8.2 (puerto 8081)
- **db**: MySQL 8.0 (puerto 3307)
- **phpmyadmin**: Gestor de BD (puerto 8082)

### 3. Esperar a que la base de datos se inicialice

La primera vez puede tardar 1-2 minutos. Puedes ver los logs con:

```bash
docker-compose logs -f db
```

Cuando veas "ready for connections" significa que está listo.

### 4. Acceder a la aplicación

Abre tu navegador en: **http://localhost:8081**

---

## 👥 Usuarios de Prueba

La base de datos viene con usuarios pre-creados:

| Rol | Email | Contraseña |
|-----|-------|------------|
| **Administrador** | admin@pos.com | admin123 |
| **Gerente** | gerente@pos.com | gerente123 |
| **Vendedor** | vendedor@pos.com | vendedor123 |
| **Cliente** | cliente@pos.com | cliente123 |

---

## 🗂️ Estructura del Proyecto

```
pos_php/
├── docker/
│   ├── Dockerfile          # Imagen PHP con Apache
│   └── php.ini             # Configuración PHP
├── database/
│   └── init.sql            # Script inicial de BD
├── config/
│   └── database.php        # Configuración y funciones
├── public/                 # Archivos públicos (DocumentRoot)
│   ├── css/
│   │   └── styles.css      # Estilos globales
│   ├── admin/              # Panel de administración
│   │   ├── dashboard.php
│   │   ├── inventario.php
│   │   ├── productos.php
│   │   ├── ventas.php
│   │   ├── proveedores.php
│   │   └── reportes.php
│   ├── tienda/             # Tienda para clientes
│   │   ├── index.php
│   │   ├── carrito.php
│   │   ├── checkout.php
│   │   └── mis-compras.php
│   ├── index.php           # Login
│   ├── register.php        # Registro
│   ├── login_process.php   # Procesar login
│   └── logout.php          # Cerrar sesión
├── docker-compose.yml      # Orquestación de contenedores
└── README.md               # Este archivo
```

---

## 🔧 Comandos Útiles

### Ver logs en tiempo real
```bash
docker-compose logs -f
```

### Reiniciar los contenedores
```bash
docker-compose restart
```

### Detener los contenedores
```bash
docker-compose down
```

### Detener y eliminar TODOS los datos (incluida la BD)
```bash
docker-compose down -v
```

### Ejecutar comandos SQL directamente
```bash
docker exec -it pos_db mysql -u pos_user -ppos_password pos_database
```

### Ver el estado de los contenedores
```bash
docker-compose ps
```

---

## 🗄️ Acceso a la Base de Datos

### Desde phpMyAdmin
Abre: **http://localhost:8082**

- **Servidor**: db
- **Usuario**: pos_user
- **Contraseña**: pos_password

### Desde MySQL Workbench u otro cliente
- **Host**: localhost
- **Puerto**: 3306
- **Usuario**: pos_user
- **Contraseña**: pos_password
- **Base de datos**: pos_database

---

## 🎯 Rutas de la Aplicación

### Públicas (sin autenticación)
- `/` - Página de login
- `/register.php` - Registro de nuevos clientes

### Administración (requiere login como admin/gerente/vendedor)
- `/admin/dashboard.php` - Panel principal
- `/admin/inventario.php` - Gestión de inventario
- `/admin/productos.php` - CRUD de productos
- `/admin/ventas.php` - Punto de venta
- `/admin/proveedores.php` - Gestión de proveedores
- `/admin/reportes.php` - Reportes y análisis

### Tienda (requiere login como cliente)
- `/tienda/index.php` - Catálogo de productos
- `/tienda/carrito.php` - Carrito de compras
- `/tienda/checkout.php` - Finalizar compra
- `/tienda/mis-compras.php` - Historial de compras

---

## 🔐 Sistema de Roles y Permisos

| Permiso | Admin | Gerente | Vendedor | Cliente |
|---------|-------|---------|----------|---------|
| Ver dashboard | ✅ | ✅ | ✅ | ❌ |
| Gestionar productos | ✅ | ✅ | ❌ | ❌ |
| Gestionar inventario | ✅ | ✅ | ❌ | ❌ |
| Realizar ventas (POS) | ✅ | ✅ | ✅ | ❌ |
| Ver reportes | ✅ | ✅ | ❌ | ❌ |
| Gestionar usuarios | ✅ | ❌ | ❌ | ❌ |
| Comprar en tienda | ❌ | ❌ | ❌ | ✅ |
| Ver mis compras | ❌ | ❌ | ❌ | ✅ |

---

## 🛠️ Personalización

### Cambiar puerto de la aplicación
Edita `docker-compose.yml`, línea 8:
```yaml
ports:
  - "TU_PUERTO:80"  # Cambia TU_PUERTO (actualmente 8081)
```

### Cambiar credenciales de la BD
Edita `docker-compose.yml`, líneas 18-21 y 28-32.

### Agregar más productos iniciales
Edita `database/init.sql`, sección de INSERT de productos.

---

## 📊 Base de Datos

### Tablas principales:
- **usuarios** - Usuarios del sistema
- **roles** - Roles de usuario
- **productos** - Catálogo de productos
- **categorias** - Categorías de productos
- **proveedores** - Proveedores
- **ventas** - Registro de ventas
- **detalles_venta** - Productos vendidos
- **movimientos_inventario** - Historial de movimientos
- **carrito** - Carrito de compras de clientes

---

## ⚠️ Seguridad

**Este es un proyecto de demostración.** Para producción, considera:

1. ✅ Cambiar todas las contraseñas por defecto
2. ✅ Usar HTTPS con certificados SSL
3. ✅ Implementar rate limiting
4. ✅ Validar y sanitizar TODAS las entradas
5. ✅ Usar prepared statements (ya implementado)
6. ✅ Implementar CSRF tokens
7. ✅ Configurar correctamente los permisos de archivos
8. ✅ Usar variables de entorno para credenciales

---

## 🐛 Resolución de Problemas

### Error: "Connection refused" al acceder a localhost:8080
- Verifica que los contenedores estén corriendo: `docker-compose ps`
- Revisa los logs: `docker-compose logs web`

### Error: "Access denied" en la base de datos
- Verifica las credenciales en `docker-compose.yml`
- Asegúrate de que el contenedor `db` esté corriendo

### Los cambios en el código no se reflejan
- Los archivos se montan como volúmenes, deberían reflejarse automáticamente
- Prueba refrescando con Ctrl+F5 (hard refresh)

### La base de datos no se inicializa
- Elimina los volúmenes y vuelve a crear: `docker-compose down -v && docker-compose up -d`

---

## 📝 To-Do / Próximas Características

- [ ] Implementar búsqueda avanzada con AJAX
- [ ] Agregar gráficas con Chart.js
- [ ] Implementar generación de códigos de barras
- [ ] Exportar reportes a PDF/Excel
- [ ] Sistema de notificaciones en tiempo real
- [ ] API REST para integración con apps móviles
- [ ] Integración con pasarelas de pago
- [ ] Sistema de facturación electrónica

---

## 👨‍💻 Desarrollo

### Ejecutar en modo desarrollo
El proyecto ya está configurado para desarrollo con:
- Recarga automática de cambios
- Errores de PHP visibles
- Logs habilitados

### Ejecutar comandos dentro del contenedor
```bash
# Bash en el contenedor web
docker exec -it pos_web bash

# MySQL CLI
docker exec -it pos_db mysql -u root -proot_password
```

---

## 📄 Licencia

Este proyecto es de código abierto para fines educativos.

---

## 🤝 Contribuciones

Las contribuciones son bienvenidas. Por favor:
1. Haz fork del proyecto
2. Crea una rama para tu feature
3. Commit tus cambios
4. Push a la rama
5. Abre un Pull Request

---

## 📞 Soporte

Para reportar bugs o solicitar features, abre un issue en el repositorio.

---

**¡Listo para usar! 🚀**
