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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>9Eleven - Registrar usuario</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/register-user.css">
</head>
<body class="register-page">

<header class="register-header">
    <a class="register-brand" href="dashboard.php" aria-label="9ELEVEN, volver al panel">9ELEVEN</a>
    <a class="register-back" href="dashboard.php">
        <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/><path d="M9 12h12"/></svg>
        <span>Volver al panel</span>
    </a>
</header>

<main class="register-main">
    <section class="register-card" aria-labelledby="register-title">
        <div class="register-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/></svg>
        </div>
        <p class="register-eyebrow">Administración</p>
        <h1 id="register-title">Registrar usuario</h1>
        <p class="register-description">Crea un acceso seguro para gestionar 9ELEVEN.</p>

        <?php if ($error): ?>
            <div class="mensaje-error" role="alert"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($exito): ?>
            <div class="mensaje-ok" role="status"><?= h($exito) ?></div>
        <?php endif; ?>

        <form method="POST" action="registrarUsuario.php">
            <?= csrfCampo() ?>
            <div class="form-grupo register-field">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" maxlength="120" value="<?= h($email) ?>" placeholder="nombre@empresa.com" required autocomplete="email">
            </div>
            <div class="form-grupo register-field">
                <label for="clave_nueva">Contraseña</label>
                <input type="password" id="clave_nueva" name="clave_nueva" minlength="6" aria-describedby="password-help" placeholder="Crea una contraseña" required autocomplete="new-password">
                <small id="password-help">Debe tener al menos 6 caracteres.</small>
            </div>
            <div class="form-grupo register-field">
                <label for="clave_confirmar">Confirmar contraseña</label>
                <input type="password" id="clave_confirmar" name="clave_confirmar" minlength="6" placeholder="Escribe de nuevo la contraseña" required autocomplete="new-password">
            </div>
            <button type="submit" name="accion_registrar" class="btn btn-rojo btn-ancho register-submit">Registrar usuario</button>
        </form>

        <p class="register-security"><span aria-hidden="true">✓</span> La contraseña se guarda de forma segura.</p>
    </section>
</main>

<footer class="register-footer">¿Algún problema, alguna cuestión? Contáctanos en alguna de nuestras redes sociales</footer>
</body>
</html>
