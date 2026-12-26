# Gestión de gimnasio

Sistema web para administrar un gimnasio: socios, planes, pagos y control de entradas en la recepción. Hecho en **PHP 8 sin frameworks** y **MySQL**.

**Demo:** https://gestion-gimnasio-jfg.vercel.app (botón "Entrar a la demo", no necesita cuenta)

![Panel con las entradas del día, los ingresos del mes y las membresías por renovar](docs/panel.png)

## Qué hace

- **Recepción:** busca al socio por documento o nombre y registra su entrada solo si la membresía está vigente. Si ya entró ese día, lo avisa y no la cuenta dos veces.
- **Socios:** registro, edición, búsqueda y filtros por estado de la membresía (al día, por vencer, vencida o sin plan), con paginación.
- **Pagos:** cada pago extiende la membresía. Si el socio renueva antes de tiempo, el periodo nuevo empieza cuando termina el actual, así no pierde días. Se pueden anular pagos (el vencimiento se recalcula solo) y descargar los del mes en CSV para Excel.
- **Planes:** nombre, duración y precio. Un plan desactivado deja de ofrecerse sin borrar el historial de lo que se vendió.
- **Panel:** entradas del día, ingresos del mes frente al mismo tramo del mes anterior, quién vence esta semana e ingresos de los últimos seis meses.

![Recepción: cada socio muestra el estado de su membresía y solo quien la tiene vigente puede registrar la entrada](docs/recepcion.png)

## Cómo está hecho

- PHP 8.4 con tipos estrictos: controlador frontal, enrutador propio, controladores, modelos y vistas separados (MVC sin frameworks).
- PDO con sentencias preparadas en todas las consultas. El registro de un pago corre en una transacción que bloquea al socio, para que dos cobros simultáneos no se solapen.
- MySQL con claves foráneas, restricciones `CHECK`, índices y una vista (`vista_membresias`) que calcula el vencimiento de cada socio a partir de sus pagos.
- Seguridad: contraseñas con `password_hash`, cookie de sesión `HttpOnly` y `SameSite`, nuevo id de sesión al ingresar, token CSRF en todos los formularios y escape de toda la salida HTML.
- Interfaz adaptable a celular en HTML, CSS y JavaScript sin librerías. Las páginas funcionan aunque el JavaScript no cargue.
- Pruebas de las reglas de membresía: `php tests/membresia_test.php`.
- Docker con [FrankenPHP](https://frankenphp.dev) y despliegue en Vercel.

## Estructura

```
app/         Controladores, modelos, sesión, enrutador y reglas de membresía
views/       Plantillas PHP
public/      Punto de entrada (index.php), CSS, JavaScript e ícono
database/    Esquema de MySQL
bin/         Instalación de la base y datos de demostración
tests/       Pruebas de las reglas de negocio
docker/      Arranque de la imagen de demostración
```

## Correrlo en local

### Con Docker

```bash
docker compose up
```

Abre http://localhost:8080. Levanta la aplicación con MySQL 8.4 y datos de ejemplo.

### Con PHP y MySQL instalados (XAMPP, Laragon o similar)

Necesitas PHP 8.1 o superior con la extensión `pdo_mysql`.

```bash
export DB_HOST=127.0.0.1 DB_NAME=gimnasio DB_USER=root DB_PASS=tu_clave
php bin/instalar.php                              # crea la base y las tablas
php -S localhost:8000 -t public public/index.php
```

Abre http://localhost:8000 y crea la cuenta de administración. En Windows usa `set VARIABLE=valor` en lugar de `export`.

Para llenar una base vacía con datos de ejemplo: `php bin/demo-seed.php`.

## Variables de entorno

| Variable | Para qué | Por defecto |
| --- | --- | --- |
| `DB_HOST`, `DB_PORT` | Servidor MySQL | `127.0.0.1`, `3306` |
| `DB_NAME` | Nombre de la base de datos | `gimnasio` |
| `DB_USER`, `DB_PASS` | Usuario y contraseña de MySQL | `root`, vacía |
| `DB_SOCKET` | Conexión por socket en lugar de host y puerto | |
| `DB_SSL` | `1` para conexión cifrada (servicios en la nube) | |
| `APP_NAME` | Nombre del gimnasio en pantalla | `Mi gimnasio` |
| `APP_TIMEZONE` | Zona horaria del negocio | `America/Bogota` |
| `APP_DEMO` | `1` muestra el botón para entrar a la demo | |
| `APP_DEBUG` | `1` muestra el detalle de los errores | |

## La demo en Vercel

Vercel construye `Dockerfile.vercel`: la aplicación con FrankenPHP y una MariaDB (compatible con MySQL) dentro del mismo contenedor, que se llena con datos ficticios al arrancar. Por eso los cambios hechos en la demo se pierden cuando el servidor se reinicia. Para un gimnasio real se usa el `Dockerfile` normal con una base MySQL administrada.

---

Hecho por [Juan Felipe Gómez Castillo](https://juan-felipe-gomez.vercel.app/).
