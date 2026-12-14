<?php
require_once 'config.php';

// Si ya hay sesión activa, ir directo al dashboard
if (estaLogueado()) {
    header('Location: dashboard.php');
    exit;
}

const MAX_INTENTOS_LOGIN = 5;
const TIEMPO_BLOQUEO_SEGUNDOS = 300; // 5 minutos

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_login'])) {
    if (!validarTokenCsrf()) {
        $error = 'Solicitud no válida. Actualiza la página e inténtalo nuevamente.';
    } else {
    $email = trim($_POST['email'] ?? '');
    $clave =$_POST['contrasena'] ?? '';
    $ip    =$_SERVER['REMOTE_ADDR'] ?? 'unknown';

    if ($email === '' || $clave === '') {$error = 'Debes ingresar email y contraseña.';
    } else {
        $claveControl = 'login_' . hash('sha256', strtolower($email) . '|' . $ip);

        if (!isset($_SESSION['control_intentos'][$claveControl])) {
            $_SESSION['control_intentos'][$claveControl] = [
                'intentos'        => 0,
                'bloqueado_hasta' => 0
            ];
        }

        $registro = &$_SESSION['control_intentos'][$claveControl];$ahora    = time();

        // Si el tiempo de bloqueo ya expiró, reiniciar contador
        if ($registro['bloqueado_hasta'] > 0 &&$ahora >= $registro['bloqueado_hasta']) {$registro['intentos']        = 0;
            $registro['bloqueado_hasta'] = 0;
        }

        // Verificar si sigue bloqueado
        if ($registro['bloqueado_hasta'] >$ahora) {
            $minutosRestantes = (int) ceil(($registro['bloqueado_hasta'] - $ahora) / 60);$error = "Demasiados intentos fallidos. Intenta nuevamente en {$minutosRestantes} minuto(s).";
        } else {
            $stmt =$pdo->prepare("SELECT * FROM administrador WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $admin =$stmt->fetch();

            $claveValida = false;

        if ($admin) {
            $claveValida = password_verify($clave, $admin['contrasena']);
        }

            if ($admin &&$claveValida) {
                // Reiniciar contador tras acceso exitoso
                unset($_SESSION['control_intentos'][$claveControl]);

                // Regenerar el ID de sesión para prevenir Session Fixation
                session_regenerate_id(true);

                // Establecer datos de la sesión autenticada
                $_SESSION['admin_id']    = $admin['ID_Administrador'];
                $_SESSION['admin_email'] = $admin['email'];

                // Redirigir al dashboard
                header('Location: dashboard.php');
                exit;
            } else {
                $registro['intentos']++;

                if ($registro['intentos'] >= MAX_INTENTOS_LOGIN) {
                    $registro['bloqueado_hasta'] =$ahora + TIEMPO_BLOQUEO_SEGUNDOS;
                    $minutos = (int) ceil(TIEMPO_BLOQUEO_SEGUNDOS / 60);$error = "Credenciales inválidas. Acceso bloqueado temporalmente por {$minutos} minutos.";
                } else {
                    $error = 'Credenciales inválidas.';
                }
            }
        }
        unset($registro);
    }
}
}?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#18254F">
<title>Iniciar sesión | 9ELEVEN</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
<div class="orb orb--one" aria-hidden="true">
</div>
<div class="orb orb--two" aria-hidden="true">
</div>
<div class="orb orb--three" aria-hidden="true">
</div>
<svg class="cube cube--one" viewBox="0 0 40 40" aria-hidden="true">
<path d="m20 3 16 9v16l-16 9-16-9V12l16-9Z"/>
<path d="m4 12 16 9 16-9M20 21v16M12 7l16 9v9"/>
</svg>
<svg class="cube cube--two" viewBox="0 0 40 40" aria-hidden="true">
<path d="m20 3 16 9v16l-16 9-16-9V12l16-9Z"/>
<path d="m4 12 16 9 16-9M20 21v16M12 7l16 9v9"/>
</svg>
<svg class="cube cube--three" viewBox="0 0 40 40" aria-hidden="true">
<path d="m20 3 16 9v16l-16 9-16-9V12l16-9Z"/>
<path d="m4 12 16 9 16-9M20 21v16M12 7l16 9v9"/>
</svg>
<svg class="cube cube--four" viewBox="0 0 40 40" aria-hidden="true">
<path d="m20 3 16 9v16l-16 9-16-9V12l16-9Z"/>
<path d="m4 12 16 9 16-9M20 21v16M12 7l16 9v9"/>
</svg>
<header class="site-header">
<a class="brand" href="index.php" aria-label="9ELEVEN, inicio">9ELEVEN</a>
</header>
<main class="page-content">
<section class="hero" aria-labelledby="hero-title">
<h1 id="hero-title">Tu inventario, siempre <span>bajo control.</span>
</h1>
<p>Plataforma web para la gestión eficiente del inventario. Controla productos, proveedores y movimientos en un solo lugar.</p>
</section>
<section id="login" class="login-card" aria-labelledby="login-title">
<div class="brand-icon" aria-hidden="true">
<svg viewBox="0 0 40 40">
<path d="m20 4 15 8v16l-15 8-15-8V12l15-8Z"/>
<path d="m5 12 15 8 15-8M20 20v16M12.5 8l15 8v8"/>
</svg>
</div>
<h2 id="login-title">Bienvenido de nuevo</h2>
<p class="login-intro">Ingresa a tu cuenta para continuar</p>
<?php if ($error): ?>
<div class="login-error" role="alert">
<?= h($error) ?>
</div>
<?php endif; ?>
<form method="POST" action="index.php#login">
<?= csrfCampo() ?>
<div class="form-field">
<label for="email">Correo electrónico</label>
<div class="input-shell">
<svg class="field-icon" viewBox="0 0 24 24" aria-label="Sobre">
<rect x="3" y="5" width="18" height="14" rx="2"/>
<path d="m4 7 8 6 8-6"/>
</svg>
<input type="email" id="email" name="email" placeholder="tucorreo@ejemplo.com" autocomplete="username" required autofocus>
</div>
</div>
<div class="form-field">
<label for="contrasena">Contraseña</label>
<div class="input-shell">
<svg class="field-icon" viewBox="0 0 24 24" aria-label="Candado">
<rect x="4" y="10" width="16" height="11" rx="2"/>
<path d="M8 10V7a4 4 0 0 1 8 0v3"/>
</svg>
<input type="password" id="contrasena" name="contrasena" placeholder="Ingresa tu contraseña" autocomplete="current-password" required>
<button class="password-toggle" type="button" aria-label="Mostrar contraseña" aria-pressed="false">
<svg viewBox="0 0 24 24" aria-hidden="true">
<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
<circle cx="12" cy="12" r="3"/>
</svg>
</button>
</div>
</div>
<div class="form-options">
<label class="remember-option">
<input type="checkbox" name="recordarme">
<span>Recordarme</span>
</label>
<a href="solicitarRecuperacion.php">¿Olvidaste tu contraseña?</a>
</div>
<button type="submit" name="accion_login" class="submit-button">Iniciar sesión</button>
</form>
</section>
</main>
<footer class="site-footer">¿Algún problema, alguna cuestión? Contáctanos en alguna de nuestras redes sociales</footer>
<script>const passwordInput=document.querySelector('#contrasena');const passwordToggle=document.querySelector('.password-toggle');passwordToggle.addEventListener('click',()=>{const visible=passwordInput.type==='password';passwordInput.type=visible?'text':'password';passwordToggle.setAttribute('aria-pressed',String(visible));passwordToggle.setAttribute('aria-label',visible?'Ocultar contraseña':'Mostrar contraseña')});</script>
</body>
</html>