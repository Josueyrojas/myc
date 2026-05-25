# 🔧 SOLUCIÓN DE PROBLEMAS - SGIVPOS

## ❌ Error: "path docker not found"

### ✅ SOLUCIÓN RÁPIDA:

El proyecto ya **NO necesita** la carpeta `docker`. Solo necesitas estos archivos:

```
pos_php/
├── public/          ✅ NECESARIO
├── config/          ✅ NECESARIO  
├── database/        ✅ NECESARIO
├── docker-compose.yml  ✅ NECESARIO
└── README.md
```

### 📝 Pasos para arreglar:

1. **Descarga la carpeta completa `pos_php`**
2. **Abre la terminal en esa carpeta**
3. **Ejecuta:**

```bash
docker-compose up -d
```

---

## ⏱️ Primera vez tarda más

La **primera vez** que ejecutas el comando, Docker descargará:
- Imagen de PHP (puede tardar 2-5 minutos)
- Imagen de MySQL
- Imagen de phpMyAdmin

Verás algo como:
```
Pulling web (php:8.2-apache)...
8.2-apache: Pulling from library/php
...
```

**Esto es NORMAL.** Solo la primera vez.

---

## 🔍 Verificar que funciona

### 1. Ver el estado de los contenedores:
```bash
docker-compose ps
```

Debes ver:
```
NAME              STATUS
pos_web           Up
pos_db            Up  
pos_phpmyadmin    Up
```

### 2. Ver los logs:
```bash
docker-compose logs -f
```

Busca el mensaje: `ready for connections` (significa que MySQL está listo)

### 3. Probar en el navegador:
- http://localhost:8080 (debe mostrar el login)

---

## 🚨 Problemas Comunes

### Problema 1: "Port 8080 is already allocated"

**Solución:** Cambia el puerto en `docker-compose.yml`

```yaml
web:
  ports:
    - "8090:80"  # Cambia 8080 por 8090 (o cualquier puerto libre)
```

Luego accede a: http://localhost:8090

---

### Problema 2: "Cannot connect to database"

**Causa:** La base de datos aún no está lista.

**Solución:** Espera 1-2 minutos más y refresca.

Para ver si está lista:
```bash
docker-compose logs db | grep "ready for connections"
```

---

### Problema 3: Docker no está instalado

**Verifica:**
```bash
docker --version
docker-compose --version
```

**Si no está instalado:**
- Windows: https://docs.docker.com/desktop/install/windows-install/
- Mac: https://docs.docker.com/desktop/install/mac-install/
- Linux: https://docs.docker.com/engine/install/

---

### Problema 4: Permisos en Linux

Si estás en Linux y tienes error de permisos:

```bash
sudo docker-compose up -d
```

O agrega tu usuario al grupo docker:
```bash
sudo usermod -aG docker $USER
```

(Luego cierra sesión y vuelve a entrar)

---

## 🔄 Resetear Todo

Si algo salió mal, resetea completamente:

```bash
# Detener y eliminar TODO
docker-compose down -v

# Eliminar imágenes (opcional)
docker system prune -a

# Volver a iniciar
docker-compose up -d
```

⚠️ **CUIDADO:** Esto borrará todos los datos de la base de datos.

---

## 📱 Comandos Útiles

### Detener los contenedores (sin borrar datos)
```bash
docker-compose stop
```

### Iniciar los contenedores detenidos
```bash
docker-compose start
```

### Reiniciar todo
```bash
docker-compose restart
```

### Ver qué contenedores están corriendo
```bash
docker ps
```

### Entrar al contenedor web
```bash
docker exec -it pos_web bash
```

### Ver logs solo del web
```bash
docker-compose logs web
```

### Ver logs solo de la BD
```bash
docker-compose logs db
```

---

## 🆘 Si Nada Funciona

1. **Verifica Docker:**
```bash
docker run hello-world
```

2. **Descarga el proyecto nuevamente**

3. **Asegúrate de estar en la carpeta correcta:**
```bash
cd pos_php
ls  # Debes ver: public, config, database, docker-compose.yml
```

4. **Limpia todo y empieza de nuevo:**
```bash
docker-compose down -v
docker-compose up -d --force-recreate
```

---

## ✅ Checklist de Verificación

Antes de abrir un issue, verifica:

- [ ] Docker está instalado y corriendo
- [ ] Estás en la carpeta `pos_php`
- [ ] Existe el archivo `docker-compose.yml`
- [ ] Existen las carpetas `public/`, `config/`, `database/`
- [ ] El puerto 8080 está libre
- [ ] Esperaste 1-2 minutos después del primer `up`

---

## 📞 ¿Necesitas Ayuda?

Si después de seguir esta guía aún tienes problemas, comparte:

1. La salida de `docker-compose logs`
2. La salida de `docker-compose ps`
3. Tu sistema operativo
4. La versión de Docker (`docker --version`)

---

**¡Con esta guía deberías resolver el 99% de problemas!** 💪
