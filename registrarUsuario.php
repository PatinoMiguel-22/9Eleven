<?php
require_once 'config.php';

// Solo un administrador con sesión activa puede registrar nuevas cuentas
requerirLogin();

$error = '';
$exito = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_registrar'])) {

    if (!csrfValido()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } else {
        $email          = trim((string) ($_POST['email'] ?? ''));
        $claveNueva     = (string) ($_POST['clave_nueva'] ?? '');
        $claveConfirmar = (string) ($_POST['clave_confirmar'] ?? '');

        if ($email === '' || $claveNueva === '' || $claveConfirmar === '') {
            $error = 'Todos los campos son obligatorios.';
        } elseif (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa un correo electrónico válido (máximo 120 caracteres).';
        } elseif ($claveNueva !== $claveConfirmar) {
            $error = 'Las contraseñas no coinciden.';
        } elseif (strlen($claveNueva) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres.';
        } else {
            try {
                // Verificar que el correo no esté registrado previamente
                $verificar = $pdo->prepare('SELECT 1 FROM administrador WHERE email = ? LIMIT 1');
                $verificar->execute([$email]);

                if ($verificar->fetchColumn()) {
                    $error = 'Ese correo electrónico ya está registrado.';
                } else {
                    $hash = password_hash($claveNueva, PASSWORD_DEFAULT);
                    $insertar = $pdo->prepare(
                        'INSERT INTO administrador (email, contrasena) VALUES (?, ?)'
                    );
                    $insertar->execute([$email, $hash]);

                    $exito = 'Usuario registrado correctamente. Ya puede iniciar sesión y recuperar su contraseña.';
                    $email = '';
                }
            } catch (Throwable $e) {
                error_log('Error en registrarUsuario.php: ' . $e->getMessage());
                $error = 'No se pudo completar el registro en este momento. Inténtalo más tarde.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>9Eleven - Registrar usuario</title>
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
        <h1>Registrar usuario</h1>

        <?php if ($error): ?>
            <div class="mensaje-error"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($exito): ?>
            <div class="mensaje-ok"><?= h($exito) ?></div>
        <?php endif; ?>

        <form method="POST" action="registrarUsuario.php">
            <?= csrfCampo() ?>
            <div class="form-grupo">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" maxlength="120" value="<?= h($email) ?>" required autocomplete="email">
            </div>
            <div class="form-grupo">
                <label for="clave_nueva">Contraseña</label>
                <input type="password" id="clave_nueva" name="clave_nueva" minlength="6" required autocomplete="new-password">
            </div>
            <div class="form-grupo">
                <label for="clave_confirmar">Confirmar contraseña</label>
                <input type="password" id="clave_confirmar" name="clave_confirmar" minlength="6" required autocomplete="new-password">
            </div>
            <button type="submit" name="accion_registrar" class="btn btn-rojo btn-ancho">Registrar usuario</button>
        </form>

        <div class="link-secundario">
            <a href="dashboard.php">Volver al Dashboard</a>
        </div>
    </div>
</div>

<footer class="footer">¿Algún problema, alguna cuestión? Contáctanos en alguna de nuestras redes sociales</footer>
</body>
</html>