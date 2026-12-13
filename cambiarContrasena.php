<?php
require_once 'config.php';

// Exigir sesión activa para acceder al cambio de contraseña
requerirLogin();

const MAX_INTENTOS_CAMBIO = 5;
const TIEMPO_BLOQUEO_SEGUNDOS = 300; // 5 minutos

$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_cambiar'])) {

    if (!csrfValido()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } else {
        $email          = trim($_POST['email'] ?? '');
        $claveActual    = $_POST['clave_actual'] ?? '';
        $claveNueva     = $_POST['clave_nueva'] ?? '';
        $claveConfirmar = $_POST['clave_confirmar'] ?? '';
        $ip             = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        if ($email === '' || $claveActual === '' || $claveNueva === '' || $claveConfirmar === '') {
            $error = 'Todos los campos son obligatorios.';
        } elseif ($claveNueva !== $claveConfirmar) {
            $error = 'La nueva contraseña y su confirmación no coinciden.';
        } elseif (strlen($claveNueva) < 6) {
            $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($claveActual === $claveNueva) {
            $error = 'La nueva contraseña debe ser diferente a la actual.';
        } else {
            $claveControl = 'cambio_' . hash('sha256', strtolower($email) . '|' . $ip);

            if (!isset($_SESSION['control_intentos'][$claveControl])) {
                $_SESSION['control_intentos'][$claveControl] = [
                    'intentos'        => 0,
                    'bloqueado_hasta' => 0
                ];
            }

            $registro = &$_SESSION['control_intentos'][$claveControl];
            $ahora    = time();

            // Si el tiempo de bloqueo ya expiró, reiniciar contador
            if ($registro['bloqueado_hasta'] > 0 && $ahora >= $registro['bloqueado_hasta']) {
                $registro['intentos']        = 0;
                $registro['bloqueado_hasta'] = 0;
            }

            // Verificar si sigue bloqueado
            if ($registro['bloqueado_hasta'] > $ahora) {
                $minutosRestantes = (int) ceil(($registro['bloqueado_hasta'] - $ahora) / 60);
                $error = "Demasiados intentos fallidos. Intenta nuevamente en {$minutosRestantes} minuto(s).";
            } else {
                try {
                    // Validar únicamente contra el administrador autenticado en sesión
                    $stmt = $pdo->prepare("SELECT * FROM administrador WHERE ID_Administrador = ? LIMIT 1");
                    $stmt->execute([$_SESSION['admin_id']]);
                    $admin = $stmt->fetch();

                    $emailCoincide = $admin && hash_equals(strtolower($admin['email']), strtolower($email));
                    $claveValida   = false;

                    if ($emailCoincide) {
                        $claveValida = password_verify($claveActual, $admin['contrasena']);
                    }

                    if (!$emailCoincide || !$claveValida) {
                        $registro['intentos']++;

                        if ($registro['intentos'] >= MAX_INTENTOS_CAMBIO) {
                            $registro['bloqueado_hasta'] = $ahora + TIEMPO_BLOQUEO_SEGUNDOS;
                            $minutos = (int) ceil(TIEMPO_BLOQUEO_SEGUNDOS / 60);
                            $error = "Credenciales inválidas. Acción bloqueada temporalmente por {$minutos} minutos.";
                        } else {
                            $error = 'Credenciales inválidas.';
                        }
                    } else {
                        // Reiniciar contador tras cambio exitoso
                        unset($_SESSION['control_intentos'][$claveControl]);

                        $hash = password_hash($claveNueva, PASSWORD_DEFAULT);
                        $upd  = $pdo->prepare("UPDATE administrador SET contrasena = ? WHERE ID_Administrador = ?");
                        $upd->execute([$hash, $admin['ID_Administrador']]);

                        session_regenerate_id(true);
                        $exito = 'Contraseña actualizada correctamente.';
                    }
                } catch (Throwable $e) {
                    error_log('Error en cambiarContrasena.php: ' . $e->getMessage());
                    $error = 'No se pudo procesar el cambio de contraseña en este momento. Inténtalo más tarde.';
                }
            }
            unset($registro);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>9Eleven - Cambiar contraseña</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="header">
    <div class="logo">
        <span style="font-weight:bold; font-size:1.4rem; letter-spacing:1px;">9ELEVEN</span>
    </div>
    <div class="usuario">
        <a href="dashboard.php">Volver al panel</a>
        <div class="avatar"></div>
    </div>
</header>

<div class="login-wrapper">
    <div class="login-caja">
        <div class="avatar-grande"></div>
        <h1>Cambiar contraseña</h1>

        <?php if ($error): ?>
            <div class="mensaje-error"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($exito): ?>
            <div class="mensaje-ok"><?= h($exito) ?></div>
        <?php endif; ?>

        <form method="POST" action="cambiarContrasena.php">
            <?= csrfCampo() ?>
            <div class="form-grupo">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="120" required>
            </div>
            <div class="form-grupo">
                <label for="clave_actual">Contraseña actual</label>
                <input type="password" id="clave_actual" name="clave_actual" required>
            </div>
            <div class="form-grupo">
                <label for="clave_nueva">Nueva contraseña</label>
                <input type="password" id="clave_nueva" name="clave_nueva" minlength="6" required>
            </div>
            <div class="form-grupo">
                <label for="clave_confirmar">Confirmar contraseña</label>
                <input type="password" id="clave_confirmar" name="clave_confirmar" minlength="6" required>
            </div>
            <button type="submit" name="accion_cambiar" class="btn btn-rojo btn-ancho">Cambiar contraseña</button>
        </form>

        <div class="link-secundario">
            <a href="dashboard.php">Volver al Dashboard</a>
        </div>
    </div>
</div>

<footer class="footer">¿Algún problema, alguna cuestión? Contáctanos en alguna de nuestras redes sociales</footer>
</body>
</html>