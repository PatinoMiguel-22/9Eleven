<?php
/**
 * config.php
 * Conexión a la base de datos + helpers de sesión/autenticación.
 * Este archivo se incluye al inicio de TODAS las páginas del sistema.
 */

// ----------------------------------------------------
// Zona horaria y configuración de entorno
// ----------------------------------------------------
date_default_timezone_set('America/Bogota');

$archivoConfiguracion = __DIR__ . '/config.local.php';
$configuracionLocalExiste = is_file($archivoConfiguracion);
$configLocal = $configuracionLocalExiste
    ? require $archivoConfiguracion
    : require __DIR__ . '/config.local.example.php';

if (!is_array($configLocal)) {
    error_log('[9Eleven Config] La configuración debe devolver un arreglo.');
    http_response_code(500);
    die('Error interno del servicio. La configuración no es válida.');
}

$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

$esProduccion = (($configLocal['app_env'] ?? '') === 'production')
    || str_starts_with(strtolower((string) ($configLocal['app_base_url'] ?? '')), 'https://')
    || $esHttps;

if ($esProduccion) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
}

if ($esProduccion && !$configuracionLocalExiste) {
    error_log('[9Eleven Config] Falta config.local.php en un entorno de producción.');
    http_response_code(500);
    die('Error interno del servicio. La configuración de producción no está disponible.');
}

// ----------------------------------------------------
// Sesión (cookies seguras en producción)
// ----------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    if ($esProduccion) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_start();
}

// ----------------------------------------------------
// Conexión a la base de datos (XAMPP / Alwaysdata - MariaDB)
// ----------------------------------------------------
define('DB_HOST', $configLocal['db_host'] ?? '127.0.0.1');
define('DB_NAME', $configLocal['db_name'] ?? 'db_9eleven');
define('DB_USER', $configLocal['db_user'] ?? 'root');
define('DB_PASS', $configLocal['db_pass'] ?? '');
$puertoEntorno = getenv('DB_PORT');
$puertoConfigurado = ($puertoEntorno !== false && $puertoEntorno !== '')
    ? $puertoEntorno
    : ($configLocal['db_port'] ?? null);
$esTiDB = str_contains(strtolower(DB_HOST), 'tidbcloud.com');
define('DB_PORT', (int) ($puertoConfigurado ?: ($esTiDB ? 4000 : 3306)));
$caEntorno = getenv('DB_SSL_CA');
$dbSslCa = ($caEntorno !== false && $caEntorno !== '')
    ? $caEntorno
    : ($configLocal['db_ssl_ca'] ?? '');

$pdoOpciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

if ($dbSslCa !== '') {
    if (!is_file($dbSslCa)) {
        error_log('[9Eleven Config] La ruta DB_SSL_CA no existe o no es legible.');
        http_response_code(500);
        die('Error interno del servicio. La configuración TLS de la base de datos no es válida.');
    }
    $pdoOpciones[PDO::MYSQL_ATTR_SSL_CA] = $dbSslCa;
} elseif ($esTiDB && is_file('/etc/ssl/certs/ca-certificates.crt')) {
    $pdoOpciones[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
}

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        $pdoOpciones
    );
    $pdo->exec("SET time_zone = '-05:00'");
} catch (PDOException $e) {
    error_log('[9Eleven DB Error] ' . $e->getMessage());
    http_response_code(500);
    die('Error interno del servicio. No fue posible conectar con la base de datos. Intenta nuevamente más tarde.');
}

/**
 * Comprueba si una columna existe sin asumir que todas las bases ya recibieron
 * la última migración. Los identificadores se validan antes de interpolarlos.
 */
function columnaExiste(PDO $conexion, string $tabla, string $columna): bool
{
    static $cache = [];
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $tabla)
        || !preg_match('/^[A-Za-z0-9_]+$/D', $columna)) {
        return false;
    }

    $clave = $tabla . '.' . $columna;
    // Solo se cachean resultados positivos. Si una columna se crea durante
    // la misma petición, una detección negativa anterior no debe quedar obsoleta.
    if (($cache[$clave] ?? false) === true) {
        return true;
    }

    try {
        $consulta = $conexion->query(
            "SHOW COLUMNS FROM `{$tabla}` LIKE " . $conexion->quote($columna)
        );
        $existe = (bool) $consulta->fetch(PDO::FETCH_ASSOC);
        if ($existe) {
            $cache[$clave] = true;
        } else {
            unset($cache[$clave]);
        }
        return $existe;
    } catch (PDOException $e) {
        error_log('[9Eleven Schema] No se pudo verificar ' . $clave . ': ' . $e->getMessage());
        unset($cache[$clave]);
        return false;
    }
}

// ----------------------------------------------------
// Helpers de autenticación
// ----------------------------------------------------

/**
 * Devuelve true si hay un administrador con sesión activa.
 */
function estaLogueado(): bool
{
    return isset($_SESSION['admin_id']);
}

/**
 * Obliga a que exista sesión activa; si no, redirige al login.
 * Se llama al inicio de toda página protegida (dashboard, productos, etc).
 */
function requerirLogin(): void
{
    if (!estaLogueado()) {
        header('Location: index.php');
        exit;
    }
}

/**
 * Escapa texto para salida segura en HTML.
 */
function h(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Formatea un número como pesos colombianos. Ej: 1200 -> $1.200
 */
function formatoPesos($valor): string
{
    return '$' . number_format((float)$valor, 0, ',', '.');
}

// ----------------------------------------------------
// Protección CSRF (token por sesión)
// ----------------------------------------------------

/**
 * Genera un token CSRF seguro y lo almacena en la sesión.
 */
function generarTokenCsrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Valida el token CSRF recibido mediante POST.
 */
function validarTokenCsrf(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token']);
}

/**
 * Devuelve el token CSRF actual.
 * Se conserva por compatibilidad con el código existente.
 */
function csrfToken(): string
{
    return generarTokenCsrf();
}

/**
 * Genera el campo oculto para formularios.
 */
function csrfCampo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(generarTokenCsrf()) . '">';
}

/**
 * Valida el token CSRF.
 * Se conserva por compatibilidad con el código existente.
 */
function csrfValido(): bool
{
    return validarTokenCsrf();
}