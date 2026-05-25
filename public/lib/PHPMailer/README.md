# PHPMailer — Instrucciones de instalación

Este proyecto **NO usa Composer**. Para que funcionen los correos, debes
instalar PHPMailer manualmente (igual que se hizo con FPDF en `lib/fpdf/`).

## Pasos

1. Descarga la última release desde:
   👉 https://github.com/PHPMailer/PHPMailer/releases

2. Extrae el ZIP descargado.

3. Copia **solo la carpeta `src/`** del ZIP extraído.

4. Pégala dentro de esta carpeta (`pos_php/lib/PHPMailer/`).

## Estructura final esperada

```
pos_php/lib/PHPMailer/
├── README.md            ← este archivo
└── src/
    ├── PHPMailer.php    ← clase principal
    ├── SMTP.php         ← cliente SMTP
    ├── Exception.php    ← excepciones
    ├── OAuth.php        ← (opcional)
    ├── POP3.php         ← (opcional)
    ├── DSNConfigurator.php
    └── Fixed/           ← (opcional, dependiendo de la versión)
```

## ¿Cómo lo carga el proyecto?

`includes/email_helper.php` registra un autoloader manual que mapea el
namespace `PHPMailer\PHPMailer\*` a `lib/PHPMailer/src/*.php`. Es decir, no
necesitas Composer ni `vendor/`. Una vez copies los archivos, el sistema
de correos funcionará.

## Verificación

Después de copiar los archivos, deberías ver:

```
lib/PHPMailer/src/PHPMailer.php
lib/PHPMailer/src/SMTP.php
lib/PHPMailer/src/Exception.php
```

Si esos 3 archivos están en su lugar, listo.
