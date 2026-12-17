# 9Eleven — Sistema de Gestión de Inventario para Minimarket

Aplicación web para controlar el inventario de un minimarket: productos, categorías, proveedores, ventas, alertas de stock y reportes. Desarrollada con **PHP nativo + MariaDB/MySQL**, siguiendo la metodología **ICONIX**.

---

## Tabla de contenido

1. [Problema que resuelve](#problema-que-resuelve)
2. [Funcionalidades](#funcionalidades)
3. [Tecnologías](#tecnologías)
4. [Arquitectura y estructura del proyecto](#arquitectura-y-estructura-del-proyecto)
5. [Base de datos](#base-de-datos)
6. [Instalación local (XAMPP)](#instalación-local-xampp)
7. [Consideraciones de seguridad](#consideraciones-de-seguridad)
8. [Despliegue en producción (Doble Despliegue)](#despliegue-en-producción-doble-despliegue)
9. [Guía para nuevos colaboradores](#guía-para-nuevos-colaboradores)
10. [Estado del proyecto y roadmap](#estado-del-proyecto-y-roadmap)
11. [Documentación del proyecto](#documentación-del-proyecto)
12. [Equipo](#equipo)

---

## Problema que resuelve

El minimarket 9Eleven no tenía un sistema centralizado de inventario. En el levantamiento de información (observación, entrevistas y encuestas) se encontraron tres problemas:

| # | Hallazgo |
|---|----------|
| 1 (crítico) | No hay notificación de escasez: los productos se agotan antes de pedir al proveedor. |
| 2 | Datos de proveedores (contactos y precios de costo) dispersos en facturas de papel. |
| 3 | No existen reportes consolidados con el valor total del inventario. |

**Objetivo:** automatizar el control de inventario, ordenar la relación con proveedores y entregar reportes útiles para decisiones de gerencia.

---

## Funcionalidades

El sistema tiene **un único rol: Administrador** (acceso total).

| Módulo | Qué hace |
|--------|----------|
| **Index** | Página principal y acceso al login. |
| **Autenticación y cuentas** | Inicio de sesión, registro de nuevos administradores (`registrarUsuario.php`), cambio de contraseña, recuperación de contraseña por correo y cierre de sesión. |
| **Dashboard** | Resumen de productos, stock, proveedores y ventas; acceso rápido para registrar usuarios; gráfica de ventas de los últimos 7 días con Chart.js (incluyendo días sin ventas y tabla alternativa). |
| **Productos** | Registrar, consultar y eliminar productos (código, precios de compra/venta, IVA, stock actual y mínimo). |
| **Categorías** | Crear, consultar y eliminar categorías. |
| **Proveedores** | Registrar, consultar y eliminar proveedores. |
| **Ventas** | Registro e historial de ventas (fecha, productos, cantidades). |
| **Alertas de stock** | Aviso cuando un producto llega o cae por debajo de su stock mínimo. |
| **Reportes** | Movimientos de inventario, productos más vendidos, stock bajo y valor total del inventario. |

**Fuera de alcance:** múltiples roles, app móvil nativa, versión de escritorio, integración con POS externos y facturación electrónica.

---

## Tecnologías

| Capa | Tecnología |
|------|-----------|
| Lenguaje backend | PHP nativo, sin framework (desarrollado con PHP 8.2/8.3) |
| Servidores web / PaaS | Apache 2.4 / Nginx (Alwaysdata) y Contenedores Docker en Render |
| Base de datos | MariaDB (10.4.32 en local / 10.11 en Alwaysdata) y TiDB Cloud (MySQL-compatible con TLS) |
| Acceso a datos | PDO con excepciones, *prepared statements* reales (`EMULATE_PREPARES = false`) y soporte SSL/TLS para nube |
| Sesiones y zona horaria | Sesiones nativas de PHP (`$_SESSION['admin_id']`) con cookies `HttpOnly`, `Secure` (HTTPS), `SameSite=Lax`, regeneración de ID y zona horaria `America/Bogota` |
| Correo transaccional | PHPMailer gestionado mediante Composer (`vendor/`) para enlaces de recuperación vía SMTP |
| Frontend | HTML, CSS propio (`assets/css/style.css`) y JavaScript. Chart.js 4.6.3 local para la gráfica de ventas del dashboard; sin frameworks frontend ni dependencias CDN. |
| Contenedores y CI/CD | Docker, Docker Compose, GitHub Actions, GitHub Container Registry (GHCR) y Render Deploy Hooks |
| Entorno de desarrollo | XAMPP / Docker Desktop |

---

## Arquitectura y estructura del proyecto

Arquitectura **cliente–servidor** clásica: el navegador hace peticiones a páginas PHP; cada página ejecuta su lógica y consulta la base de datos vía PDO. En producción opera bajo un esquema de **doble despliegue** (hosting tradicional + nube contenerizada):

```
                        ┌──▶ Alwaysdata (Apache/PHP 8.3) ──PDO──▶ MariaDB
Navegador ──HTTPS───────┤
                        └──▶ Render (Docker PHP 8.2) ────PDO+TLS─▶ TiDB Cloud
```

Estructura de archivos del repositorio:

```
9eleven/
├── .github/
│   └── workflows/             # Pipelines CI/CD (build Docker, push a GHCR y Deploy Hooks)
├── Dockerfile                 # Imagen de producción PHP 8.2 + Apache + Composer
├── docker-compose.yml         # Orquestación local/demo (app + MariaDB)
├── index.php                  # Página principal / login
├── dashboard.php              # Panel con resumen general y acceso a registro de usuarios
├── productos.php              # Módulo de productos
├── categorias.php             # Módulo de categorías
├── proveedores.php            # Módulo de proveedores
├── entradas.php               # Entradas de mercancía (historial y registro)
├── ventas.php                 # Módulo de ventas
├── reportes.php               # Módulo de reportes
├── registrarUsuario.php       # Registro de nuevos administradores (requiere sesión activa)
├── cambiarContrasena.php      # Cambio de contraseña (pide email y contraseña actual)
├── solicitarRecuperacion.php  # Solicitud de enlace para recuperar contraseña
├── restablecerContrasena.php  # Formulario para restablecer contraseña con token válido
├── alertaStock.php            # Alertas de stock (enlazado desde el menú)
├── cerrarSesion.php           # Cierre de sesión (formulario POST con CSRF desde el header)
├── config.local.example.php   # Plantilla de credenciales (se copia como config.local.php)
├── config.local.php           # Credenciales privadas de entorno (NO se sube; está en .gitignore)
├── config.php                 # Conexión PDO (soporta config.local.php y variables de entorno), zona horaria y helpers
├── composer.json              # Dependencias PHP, incluida PHPMailer
├── db_9eleven.sql             # Script universal de creación y datos iniciales (compatible con MariaDB y TiDB Cloud)
├── migraciones/
│   └── 003_recuperacion_contrasena.sql # Tabla de tokens para bases existentes
├── assets/
│   ├── css/
│   │   └── style.css          # Hoja principal de estilos
│   ├── js/
│   │   └── dashboard.js       # Lógica de la gráfica de ventas del dashboard
│   ├── vendor/
│   │   └── chartjs/
│   │       ├── chart.umd.min.js # Chart.js 4.6.3 local
│   │       └── LICENSE.md       # Licencia MIT de Chart.js
│   └── img/                   # Imágenes
└── includes/
    ├── correoRecuperacion.php # Envío SMTP del enlace con PHPMailer
    ├── layout_inicio.php      # Apertura de layout común (cabecera + menú lateral)
    ├── layout_fin.php         # Cierre de layout común (pie de página + scripts)
    ├── header.php             # Cabecera común
    ├── sidebar.php            # Menú lateral
    └── footer.php             # Pie de página
```

**Convención del proyecto:** cada módulo vive en un solo archivo `.php` y las piezas de interfaz repetidas están en `includes/`.

### `config.php` — lo primero que hay que leer

Se incluye al inicio de cada página y hace tres cosas:

1. Configura la zona horaria (`America/Bogota`), parámetros seguros de cookies (detectando HTTPS directo o detrás de proxy inverso como Render) e inicia la sesión (`session_start()`).
2. Lee las credenciales desde `config.local.php` (entornos tradicionales como XAMPP/Alwaysdata) o directamente desde variables de entorno del sistema (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_BASE_URL`, `MAIL_*` en Render/Docker), activando automáticamente cifrado TLS (`PDO::MYSQL_ATTR_SSL_CA`) cuando se conecta a TiDB Cloud. Si la conexión falla, muestra un mensaje genérico sin detalles técnicos (RNF-04) y registra el error real con `error_log()`.
3. Define funciones auxiliares que debes usar en vez de reinventarlas:

| Función | Para qué sirve |
|---------|----------------|
| `requerirLogin()` | Ponla al inicio de **toda** página protegida; redirige a `index.php` si no hay sesión. |
| `estaLogueado()` | `true` si hay un administrador con sesión activa. |
| `csrfCampo()` | Imprime el `<input type="hidden">` con el token CSRF dentro de los formularios `POST`. |
| `csrfValido()` | Valida que el token CSRF recibido por `POST` coincida con el de la sesión activa. |
| `h($texto)` | Escapa texto para imprimirlo en HTML de forma segura (anti-XSS). |
| `formatoPesos($valor)` | Formatea pesos colombianos: `1200` → `$1.200`. |

> ⚠️ El diagrama de paquetes del documento funcional plantea archivos separados (`nuevoProducto.php`, `consultarProducto.php`, `eliminarProducto.php`, …), pero el código actual los agrupa por módulo. Se considera la estructura real la de arriba. El menú lateral se define en `includes/sidebar.php` (arreglo `$items`) y el cierre de sesión está en `includes/header.php`.

---

## Base de datos

Motores soportados: **MariaDB 10.11** (Alwaysdata / Docker / XAMPP) y **TiDB Cloud Serverless** (Render). Script de creación e importación de datos de ejemplo: [`db_9eleven.sql`](db_9eleven.sql) (esquema universal con `PRIMARY KEY` y `AUTO_INCREMENT` declarados dentro de cada `CREATE TABLE` para compatibilidad multiplataforma).

### Modelo

```mermaid
erDiagram
    ADMINISTRADOR ||--o{ VENTAS : registra
    VENTAS ||--|{ DETALLE_VENTAS : contiene
    PRODUCTOS ||--o{ DETALLE_VENTAS : vendido_en
    CATEGORIAS ||--o{ PRODUCTOS : clasifica
    CATEGORIAS ||--o{ PROVEEDORES : clasifica
    PROVEEDORES ||--o{ ENTRADAS : suministra
    ADMINISTRADOR ||--o{ ENTRADAS : registra
    ENTRADAS ||--|{ DETALLE_ENTRADAS : contiene
    PRODUCTOS ||--o{ DETALLE_ENTRADAS : recibido_en
    ADMINISTRADOR ||--o{ RECUPERACIONES_CONTRASENA : solicita

    ADMINISTRADOR {
        int ID_Administrador PK
        varchar email UK
        varchar contrasena
    }
    RECUPERACIONES_CONTRASENA {
        int ID_Recuperacion PK
        int ID_Administrador FK
        char token_hash UK
        datetime creado_en
        datetime expira_en
        datetime usado_en
    }

    CATEGORIAS {
        int ID_Categoria PK
        varchar nombreCategoria UK
    }
```

| Tabla | Descripción | Campos principales |
|-------|-------------|--------------------|
| `administrador` | Credenciales de acceso | `ID_Administrador` (PK), `email` (`varchar(120)`, UNIQUE), `contrasena` (`varchar(255)`) |
| `categorias` | Tipos de producto | `ID_Categoria` (PK), `nombreCategoria` (`varchar(100)`, UNIQUE) |
| `productos` | Catálogo con precios y stock | `ID_Producto` (PK), `codigoProducto` (UNIQUE), `nombreProducto`, `informacionGeneral`, `precioCompra`, `precioVenta`, `iva`, `stockActual`, `stockMinimo`, `activo`, `ID_Categoria` (FK) |
| `proveedores` | Empresas que surten mercancía | `ID_Proveedor` (PK), `nombreEmpresa`, `telefono`, `contacto`, `ID_Categoria` (FK) |
| `ventas` | Encabezado de cada venta | `ID_Venta` (PK), `fechaVenta` (DATE), `totalVenta`, `ID_Administrador` (FK) |
| `detalle_ventas` | Líneas de cada venta | `ID_Detalle` (PK), `ID_Venta` (FK), `ID_Producto` (FK), `cantidad`, `precioUnitario`, `subtotal` |
| `entradas` | Encabezado de cada entrada de mercancía | `ID_Entrada` (PK), `fechaEntrada` (DATE), `totalEntrada`, `ID_Proveedor` (FK), `ID_Administrador` (FK) |
| `detalle_entradas` | Líneas de cada entrada | `ID_Detalle` (PK), `ID_Entrada` (FK), `ID_Producto` (FK), `cantidad`, `precioUnitario`, `subtotal` |
| `recuperaciones_contrasena` | Tokens de recuperación de un solo uso | `ID_Recuperacion` (PK), `ID_Administrador` (FK), `token_hash` (UNIQUE), `creado_en`, `expira_en`, `usado_en` |

Datos de ejemplo incluidos: administradores iniciales, 4 categorías (Bebidas, Snacks, Lácteos, Aseo), 3 productos, 2 proveedores y 1 venta.

### Decisiones de diseño que hay que conocer

- **No existen las tablas `reportes` ni `alerta_stock`**, a propósito. Los reportes y las alertas se **calculan con consultas SQL** (por ejemplo, una alerta es un producto con `stockActual <= stockMinimo`). Por eso el diagrama ER del documento funcional, que sí las dibuja, está desactualizado respecto al script.
- **El stock vive en `productos.stockActual`**, con el mínimo en `productos.stockMinimo`.
- **Una venta se guarda en dos tablas:** el encabezado en `ventas` y cada producto vendido en `detalle_ventas`, con el precio unitario del momento.
- **Qué pasa al borrar (claves foráneas):**

| Si borras… | Efecto |
|-----------|--------|
| una categoría | `productos.ID_Categoria` y `proveedores.ID_Categoria` quedan en `NULL` |
| una venta | se borran sus líneas de `detalle_ventas` (CASCADE) |
| un producto que ya se vendió | la base lo **rechaza** (no hay `ON DELETE`) |
| el administrador con ventas | la base lo **rechaza** |
| un producto que ya se recibió en una entrada | la base lo **rechaza** (no hay `ON DELETE`) |
| un proveedor con entradas | `entradas.ID_Proveedor` queda en `NULL` (el historial se conserva) |
| una entrada | se borran sus líneas de `detalle_entradas` (CASCADE) |

- **Las entradas de mercancía** se guardan en dos tablas, igual que las ventas: el encabezado en `entradas` y cada producto recibido en `detalle_entradas`, con el precio unitario del momento. Al registrar una entrada se suma la cantidad a `productos.stockActual` dentro de una transacción.
- **Las contraseñas se almacenan mediante `password_hash()`**. El script `db_9eleven.sql` incluye los hashes bcrypt de las contraseñas administrativas, nunca texto plano.

---

## Instalación local (XAMPP)

### Requisitos

- [XAMPP](https://www.apachefriends.org/) con **PHP 8.3** y **MariaDB 10.11** (o cualquier stack Apache + PHP ≥ 8.1 + MySQL/MariaDB).
- Git y [Composer](https://getcomposer.org/).

### Pasos

1. **Clonar** el repositorio dentro de la carpeta pública de XAMPP:

   ```bash
   cd C:\xampp\htdocs          # Linux/macOS: /opt/lampp/htdocs
   git clone https://github.com/<usuario>/<repositorio>.git 9eleven
   ```

2. **Iniciar** Apache y MySQL desde el panel de XAMPP.

3. **Crear la base de datos e importar el script:**
   - Abrir `http://localhost/phpmyadmin`.
   - Pestaña **Importar** → seleccionar `db_9eleven.sql`.
   - Si phpMyAdmin pide una base primero, crea `db_9eleven` (cotejamiento `utf8mb4_unicode_ci`) y luego importa dentro de ella. El nombre debe coincidir con `db_name` en `config.local.php`.

4. **Instalar las dependencias.** Desde la carpeta `9eleven`, ejecuta:

   ```bash
   composer install
   ```

   Composer instala PHPMailer en `vendor/`, que está excluido de Git.

5. **Configurar la conexión y el correo.** Copia la plantilla como `config.local.php` (este archivo no se sube al repositorio):

   ```bash
   copy config.local.example.php config.local.php     # Windows
   cp config.local.example.php config.local.php       # Linux/macOS
   ```

   Los valores de la base de datos son los por defecto de XAMPP (`127.0.0.1`, base `db_9eleven`, usuario `root`, sin contraseña). Edita también `app_base_url` si instalaste el proyecto en otra ruta y completa la sección `mail` con el host, puerto, cifrado, usuario y contraseña SMTP y el correo remitente. No compartas ni subas `config.local.php`.

6. **Abrir** `http://localhost/9eleven/`.

7. **Probar la recuperación** desde «¿Olvidaste tu contraseña?» en el login. Ingresa el correo de prueba y abre el enlace recibido antes de que venza. Si la base ya existía, ejecuta una sola vez `migraciones/003_recuperacion_contrasena.sql` en phpMyAdmin antes de probar.

8. **Iniciar sesión** con las credenciales administrativas configuradas en `db_9eleven.sql`; una vez dentro, puedes crear nuevos administradores desde **Registrar usuario** (`registrarUsuario.php`).

### Problemas comunes

| Síntoma | Causa probable |
|---------|----------------|
| "No se pudo conectar con el sistema" | MySQL no está iniciado o los datos de `config.local.php` son incorrectos. El detalle técnico queda registrado internamente en el log de errores de PHP/Apache. |
| "El sistema no está configurado" | Falta `config.local.php`: cópialo desde `config.local.example.php`. |

---

## Consideraciones de seguridad

El sistema implementa controles base para operar en entorno web (RNF-04):

- **Configuración aislada:** Las credenciales de base de datos y SMTP residen en `config.local.php` (excluido por `.gitignore` y restringido con `chmod 600` en servidor) o en variables de entorno cifradas del proveedor cloud.
- **Conexiones cifradas:** HTTPS obligatorio en ambos despliegues y conexión TLS hacia TiDB Cloud.
- **Control de acceso y CSRF:** Todas las vistas internas exigen sesión mediante `requerirLogin()` (incluido el alta de nuevos administradores en `registrarUsuario.php`) y los formularios `POST` validan tokens mediante `csrfCampo()` / `csrfValido()`.
- **Manejo silencioso de errores:** Los fallos de conexión o consultas PDO se capturan y registran con `error_log()` sin exponer credenciales ni rutas del servidor al navegador.

> ⚠️ Las contraseñas de prueba incluidas en `db_9eleven.sql` deben actualizarse mediante **Cambiar contraseña** (`cambiarContrasena.php`) al operar con datos reales.

---

## Despliegue en producción (Doble Despliegue)

El proyecto mantiene **dos entornos productivos activos** que permiten comparar un modelo PaaS tradicional frente a una arquitectura moderna contenerizada con CI/CD:

| Característica | Entorno 1: Alwaysdata (Hosting PaaS) | Entorno 2: Render + TiDB Cloud (Docker & CI/CD) |
|----------------|--------------------------------------|-------------------------------------------------|
| **URL pública** | https://proyecto9eleven.alwaysdata.net | https://proyecto9eleven.onrender.com |
| **Servidor / Runtime** | Apache / Nginx + PHP 8.3 nativo | Contenedor Docker (`php:8.2-apache`) en Linux |
| **Base de datos** | MariaDB 10.11 (`mysql-proyecto9eleven.alwaysdata.net`) | TiDB Cloud Serverless (puerto `4000`, TLS activo) |
| **Configuración** | Archivo `config.local.php` (`chmod 600`) | Variables de entorno inyectadas en Render |
| **Automatización** | Actualización vía `git pull` / SSH o workflow dedicado | GitHub Actions → Build imagen en GHCR → Render Deploy Hook |

### Entorno 1 — Alwaysdata (Plan Free)

1. **Base de datos:** Creación de la base `proyecto9eleven_db_9eleven` en MariaDB e importación de `db_9eleven.sql` mediante phpMyAdmin.
2. **Código y dependencias (vía SSH en `~/www/`):** Clonado de la rama `main` e instalación de PHPMailer sin paquetes de desarrollo:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. **Configuración privada (`config.local.php`):** Creación de `~/www/config.local.php` (ignorado por `.gitignore` y protegido con `chmod 600`) a partir de `config.local.example.php`, definiendo credenciales de MariaDB, `app_base_url` en HTTPS y credenciales SMTP.
4. **Actualizaciones posteriores:**
   ```bash
   cd ~/www
   git pull origin main
   ```

### Entorno 2 — Render + TiDB Cloud (Contenedores y CI/CD)

1. **Base de datos en la nube (TiDB Cloud):**
   - Creación de un clúster **Serverless** y del esquema `db_9eleven`.
   - Importación de `db_9eleven.sql` desde el **SQL Editor** de TiDB Cloud (añadiendo `USE db_9eleven;` al inicio).
2. **Pipeline de Integración y Despliegue Continuo (GitHub Actions + GHCR):**
   - Cada `push` a `main` dispara el flujo de trabajo que construye la imagen definida en `Dockerfile` (instalando extensiones `pdo_mysql` y dependencias con Composer) y la publica en **GitHub Container Registry (`ghcr.io`)**.
   - El paso final invoca el **Deploy Hook** de Render para actualizar el servicio web automáticamente.
3. **Configuración en Render (Web Service):**
   - En **Environment Variables** se configuran: `DB_HOST`, `DB_PORT` (`4000`), `DB_NAME` (`db_9eleven`), `DB_USER`, `DB_PASS`, `APP_BASE_URL` (`https://proyecto9eleven.onrender.com`) y las variables `MAIL_*` para PHPMailer.

### Despliegue rápido con Docker Compose (Local / Ubuntu / Killercoda)

El repositorio incluye `Dockerfile` y `docker-compose.yml` para levantar toda la aplicación junto con una instancia de MariaDB pre-cargada con `db_9eleven.sql` en cualquier servidor Linux:

```bash
git clone https://github.com/PatinoMiguel-22/9Eleven.git
cd 9Eleven
export MARIADB_ROOT_PASSWORD='define-una-clave-local-fuerte'
docker compose up -d --build
```

La variable `MARIADB_ROOT_PASSWORD` es obligatoria para el entorno local y no debe guardarse en Git. Si utilizas un archivo `.env`, mantenlo excluido del repositorio.

La aplicación queda accesible en `http://localhost:8080` (o en el puerto mapeado del entorno).

### Checklist antes de publicar

- [ ] Las credenciales de producción **no** están en el repositorio (`config.local.php` fuera de Git y con `chmod 600`; secretos en Render/GitHub).
- [ ] Usuario de BD con permisos limitados (no `root`).
- [ ] Contraseñas hasheadas con bcrypt y claves iniciales actualizadas.
- [ ] `display_errors = Off` en producción (`php.ini`).
- [ ] HTTPS activo en ambos dominios (`alwaysdata.net` y `onrender.com`).
- [ ] Copias de seguridad programadas de la base de datos.

---

## Guía para nuevos colaboradores

### Cómo está pensado el código

- Cada módulo (`productos.php`, `ventas.php`, …) mezcla la lógica PHP y la vista HTML en el mismo archivo.
- `config.php` se incluye en todas las páginas: da la conexión `$pdo` y los helpers (`requerirLogin()`, `csrfCampo()`, `csrfValido()`, `h()`, `formatoPesos()`).
- Cabecera, menú y pie salen de `includes/`; si cambias el menú, lo haces en `sidebar.php` una sola vez.
- Los estilos están centralizados en `assets/css/style.css`.

### Anatomía de una página

Todas las páginas siguen el mismo orden (tómalo como plantilla):

```php
<?php
require_once 'config.php';   // sesión + $pdo + helpers
requerirLogin();             // solo en páginas protegidas
$paginaActual = 'productos.php';

// 1) Procesar acciones POST verificando csrfValido() (cada botón tiene name="accion_...")
// 2) Consultar datos con $pdo->prepare(...) dentro de try/catch
// 3) HTML: include layout_inicio.php, contenido, include layout_fin.php
```

- **Login** (`index.php`): busca al administrador por `email`, valida la contraseña exclusivamente con `password_verify()` y guarda `$_SESSION['admin_id']` y `$_SESSION['admin_email']` al iniciar sesión correctamente.
- **Vistas dentro de un módulo:** `productos.php` usa `?vista=lista|nuevo|consultar|eliminar` para mostrar distintos formularios en la misma página; las acciones llegan por POST (`accion_nuevo`, `accion_eliminar`, `accion_consultar`).
- **Mensajes:** variables `$error` y `$exito`, impresas con las clases CSS `mensaje-error` y `mensaje-ok`.
- **Menú:** `includes/sidebar.php` tiene un arreglo `$items` (archivo => etiqueta). Para agregar un módulo, crea el `.php`, define `$paginaActual` con su nombre de archivo y añade la entrada al arreglo; así se resalta como activo.
- **Alerta de stock bajo:** un producto está "bajo" cuando `stockActual <= stockMinimo`. La misma regla se usa en el dashboard y en productos.

### Flujo de trabajo con Git

```bash
git checkout -b feature/nombre-corto      # una rama por tarea
# ... trabajar ...
git commit -m "feat(productos): agregar edición de productos"
git push origin feature/nombre-corto
# abrir Pull Request hacia main
```

- Ramas: `feature/…`, `fix/…`, `docs/…`.
- Commits sugeridos: `feat:`, `fix:`, `docs:`, `refactor:`.
- Todo cambio entra por **Pull Request** con al menos una revisión.
- Mira las [issues](../../issues) con la etiqueta `good first issue` para empezar.

### Buenas prácticas que pedimos

- Usar **consultas preparadas** (PDO `prepare`/`execute`) — nunca concatenar variables en SQL.
- Llamar `requerirLogin()` al inicio de toda página protegida y validar `csrfValido()` en todo `POST`.
- Imprimir datos con `h()`; mostrar dinero con `formatoPesos()`.
- No subir credenciales (`config.local.php`) ni datos reales al repositorio.
- Probar a mano el flujo completo del módulo que tocas antes de abrir el PR.

---

## Estado del proyecto y roadmap

### Qué hace hoy cada módulo (verificado en el código)

| Módulo | Estado actual |
|--------|---------------|
| Login (`index.php`) | Funciona. Mensaje de error genérico y validación de contraseña con `password_verify()`. |
| Dashboard | Muestra 4 indicadores (productos, alertas, proveedores y ventas de hoy), botón de acceso rápido `+ Registrar usuario`, los últimos 6 movimientos, las 6 alertas con menos stock y una gráfica de ventas de los últimos 7 días con Chart.js y tabla alternativa. |
| Productos | Crear, editar, consultar, eliminar y activar/desactivar (esta última acción requiere la migración 004). La eliminación conserva la restricción de integridad: no permite borrar productos con movimientos relacionados. |
| Ventas | Registra ventas con detalle, valida stock en servidor dentro de una transacción, bloquea los productos implicados y descuenta existencias; también permite consultar el historial y el detalle. |
| Alertas de stock | `alertaStock.php` lista **todos** los productos con `stockActual <= stockMinimo`, ordenados por faltante, con etiqueta `CRÍTICO` (stock 0) o `BAJO`. Además hay un resumen de 6 en el dashboard y la columna *Estado* en productos. No muestra categoría ni proveedor. |
| Categorías | Crear, consultar y eliminar; muestra cuántos productos tiene cada una. |
| Proveedores | Crear, consultar y eliminar; guarda empresa, contacto, teléfono y categoría, y se relaciona con las entradas de mercancía. |
| Reportes | Solo 1 de los 4 reportes pedidos: **productos más vendidos** (con filtro), más dos indicadores del mes. Faltan movimientos de inventario, stock bajo y valor del inventario. |
| Registro de usuarios | `registrarUsuario.php` requiere sesión activa (`requerirLogin()`), valida CSRF, formato y longitud de correo (`<= 120`), verifica duplicados y registra nuevos administradores con `password_hash()`. |
| Cambiar contraseña | `cambiarContrasena.php` requiere sesión activa; pide email, contraseña actual y nueva contraseña (mínimo 6 caracteres), aplica bloqueo temporal tras 5 intentos fallidos, regenera la sesión y maneja errores de BD de forma silenciosa. |
| Recuperar contraseña | `solicitarRecuperacion.php` envía un enlace por SMTP; `restablecerContrasena.php` acepta tokens vigentes de un solo uso y guarda la clave con `password_hash()`. |
| Cerrar sesión | `cerrarSesion.php` solo acepta peticiones POST con token CSRF válido; el botón *Log Out* del header es un formulario. Vacía `$_SESSION`, borra la cookie de sesión del navegador, destruye la sesión y redirige al login. |

### Pendientes principales

El documento de revisión de requerimientos aprobó el alcance pero dejó hallazgos funcionales pendientes; al revisar el código se consolidan los siguientes:

| Pendiente | Origen |
|-----------|--------|
| Editar productos, categorías y proveedores (hoy solo hay crear/consultar/eliminar) | CU 2.2.4, 2.3.4, 2.4.4 |
| Caso de uso explícito de **nueva venta** | CU 2.5.1 |
| Reportes que faltan: movimientos de inventario, stock bajo y valor del inventario | RF-14 |

El listado completo de tareas, con descripción y criterios de aceptación en [Issues](../../issues).

---

## Documentación del proyecto

El **Documento Funcional** (PDF) incluye: acta de apertura, hallazgos, prototipos de interfaz (GUI), levantamiento y revisión de requerimientos, casos de uso, diagramas de robustez, estado, actividad y secuencia, diagrama de clases, ER extendido, paquetes, componentes y diseño de datos.

Se recomienda guardarlo en `docs/` dentro del repositorio.

---

## Equipo

| Integrante | Rol en el proyecto |
|------------|--------------------|
| Felipe Nuñez Navarro | Diseño de interfaces y arquitectura del sistema; modelo lógico de la BD |
| Jorge Humberto Leyes Rojas | Modelado y arquitectura (casos de uso, clases, paquetes, estados) |
| Manuel Alejandro Mera Ruiz | Requisitos, modelado de procesos y datos (actividad, ER); desarrollo backend/frontend |

## Auditoría técnica y despliegue seguro

Se mantiene una revisión técnica incremental y una lista de verificación para preparar cambios sin comprometer la versión estable:

- [Auditoría técnica inicial y plan de mejora](docs/Technical/auditoria-y-plan-mejoras.md)
- [Lista de validación y despliegue seguro](docs/Technical/validacion-despliegue-seguro.md)

Estos documentos distinguen hallazgos confirmados por lectura estática de pruebas pendientes. No sustituyen pruebas dinámicas ni autorizan por sí solos un despliegue en producción.

### Conexión a base de datos en producción

La aplicación respeta `DB_PORT`. Si no se define, utiliza `3306` para MariaDB/Alwaysdata y `4000` para hosts `*.tidbcloud.com` (TiDB Cloud). `DB_SSL_CA` es opcional y permite indicar una CA PEM; en TiDB Cloud se conserva como fallback el almacén CA del sistema del contenedor. No es necesario cambiar el workflow de despliegue para esta compatibilidad. Verifica que el puerto/host coincidan con los datos de conexión actuales del clúster TiDB.

### Migración 004: estado de productos

La aplicación mantiene compatibilidad temporal con bases existentes que aún no tengan `productos.activo`: ventas y entradas siguen mostrando el catálogo completo, y la acción de activar/desactivar queda deshabilitada hasta aplicar la migración. Para habilitar esa función, respalda la base y ejecuta una vez `migraciones/004_estado_productos.sql`. El esquema inicial `db_9eleven.sql` ya incluye la columna para instalaciones nuevas. La migración agrega el campo con valor predeterminado `1`, preservando los productos actuales. No vuelvas a importar el SQL inicial sobre una base con datos.

### Docker Compose: credenciales locales

El entorno Docker ya no incluye una contraseña predeterminada para MariaDB. Antes de iniciar el stack, define una contraseña local fuerte mediante la variable `MARIADB_ROOT_PASSWORD` en tu entorno o en un archivo `.env` local (no lo subas al repositorio):

```bash
MARIADB_ROOT_PASSWORD='una-clave-local-fuerte' docker compose up --build
```

En Render configura `APP_ENV=production` y las variables de conexión de base de datos como secretos del servicio. En Alwaysdata conserva `config.local.php` fuera del control de versiones, con permisos restringidos y `app_env` establecido en `production`. La aplicación ahora rechaza iniciar en producción si falta ese archivo de configuración.
