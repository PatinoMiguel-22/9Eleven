<?php
require_once 'config.php';

$token = trim((string) ($_POST['token'] ?? $_GET['token'] ?? ''));
$hashToken = $token !== '' ? hash('sha256', $token) : '';
$error = '';
$exito = '';
$tokenValido = false;

if ($hashToken !== '') {
    try {
        $consulta = $pdo->prepare(
            'SELECT ID_Recuperacion FROM recuperaciones_contrasena
             WHERE token_hash = ? AND usado_en IS NULL AND expira_en > NOW()
             LIMIT 1'
        );
        $consulta->execute([$hashToken]);
        $tokenValido = (bool) $consulta->fetch();
    } catch (Throwable $exception) {
        error_log('Validación del enlace de recuperación: ' . $exception->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf()) {
        $error = 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.';
    } elseif (!$tokenValido) {
        $error = 'El enlace no es válido, ya fue utilizado o venció. Solicita uno nuevo.';
    } else {
        $claveNueva = (string) ($_POST['clave_nueva'] ?? '');
        $claveConfirmar = (string) ($_POST['clave_confirmar'] ?? '');

        if ($claveNueva === '' || $claveConfirmar === '') {
            $error = 'Completa ambos campos.';
        } elseif ($claveNueva !== $claveConfirmar) {
            $error = 'Las contraseñas no coinciden.';
        } elseif (strlen($claveNueva) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres.';
        } else {
            try {
                $pdo->beginTransaction();

                $bloquear = $pdo->prepare(
                    'SELECT ID_Recuperacion, ID_Administrador
                     FROM recuperaciones_contrasena
                     WHERE token_hash = ? AND usado_en IS NULL AND expira_en > NOW()
                     LIMIT 1 FOR UPDATE'
                );
                $bloquear->execute([$hashToken]);
                $recuperacion = $bloquear->fetch();

                if (!$recuperacion) {
                    $pdo->rollBack();
                    $tokenValido = false;
                    $error = 'El enlace no es válido, ya fue utilizado o venció. Solicita uno nuevo.';
                } else {
                    $hashClave = password_hash($claveNueva, PASSWORD_DEFAULT);
                    $actualizarClave = $pdo->prepare(
                        'UPDATE administrador SET contrasena = ? WHERE ID_Administrador = ?'
                    );
                    $actualizarClave->execute([$hashClave, $recuperacion['ID_Administrador']]);

                    $marcarUsado = $pdo->prepare(
                        'UPDATE recuperaciones_contrasena SET usado_en = NOW() WHERE ID_Recuperacion = ?'
                    );
                    $marcarUsado->execute([$recuperacion['ID_Recuperacion']]);
                    $pdo->commit();

                    $tokenValido = false;
                    $exito = 'La contraseña se actualizó. Ya puedes iniciar sesión.';
                }
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Restablecimiento de contraseña: ' . $exception->getMessage());
                $error = 'No se pudo completar el cambio. Solicita un nuevo enlace e inténtalo otra vez.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Establecer contraseña - 9Eleven</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="header">
    <div class="logo"><a href="index.php" style="font-weight:bold; font-size:1.4rem;">9ELEVEN</a></div>
    <div class="usuario"><a href="index.php#login">Iniciar sesión</a><div class="avatar"></div></div>
</header>

<div class="login-wrapper">
    <div class="login-caja">
        <h1>Establecer nueva contraseña</h1>

        <?php if ($error): ?>
            <div class="mensaje-error"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($exito): ?>
            <div class="mensaje-ok"><?= h($exito) ?></div>
        <?php endif; ?>

        <?php if ($tokenValido && !$exito): ?>
            <form method="POST" action="restablecerContrasena.php">
                <?= csrfCampo() ?>
                <input type="hidden" name="token" value="<?= h($token) ?>">
                <div class="form-grupo">
                    <label for="clave_nueva">Nueva contraseña</label>
                    <input type="password" id="clave_nueva" name="clave_nueva" minlength="6" required autocomplete="new-password">
                </div>
                <div class="form-grupo">
                    <label for="clave_confirmar">Confirmar contraseña</label>
                    <input type="password" id="clave_confirmar" name="clave_confirmar" minlength="6" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-rojo btn-ancho">Guardar contraseña</button>
            </form>
        <?php elseif (!$exito): ?>
            <div class="link-secundario"><a href="solicitarRecuperacion.php">Solicitar un enlace nuevo</a></div>
        <?php else: ?>
            <div class="link-secundario"><a href="index.php#login">Ir al inicio de sesión</a></div>
        <?php endif; ?>
    </div>
</div>

<footer class="footer">¿Algún problema, alguna cuestión? Contáctanos en alguna de nuestras redes sociales</footer>
</body>
</html>
