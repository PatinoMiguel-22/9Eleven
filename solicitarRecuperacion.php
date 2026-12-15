<?php
require_once 'config.php';
require_once 'includes/correoRecuperacion.php';
require_once 'includes/recuperacionContrasena.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf()) {
        $error = 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.';
    } else {
        // La respuesta es igual para correos registrados y no registrados.
        $mensaje = 'Si el correo está registrado, recibirás un enlace para recuperar tu contraseña.';
        $email = trim((string) ($_POST['email'] ?? ''));
        $urlBase = rtrim((string) ($configLocal['app_base_url'] ?? ''), '/');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) && filter_var($urlBase, FILTER_VALIDATE_URL)) {
            try {
                $consulta = $pdo->prepare(
                    'SELECT ID_Administrador FROM administrador WHERE email = ? LIMIT 1'
                );
                $consulta->execute([$email]);
                $admin = $consulta->fetch();

                if ($admin) {
                    $reciente = $pdo->prepare(
                        'SELECT 1 FROM recuperaciones_contrasena
                         WHERE ID_Administrador = ? AND creado_en >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                         LIMIT 1'
                    );
                    $reciente->execute([$admin['ID_Administrador']]);

                    if (!$reciente->fetchColumn()) {
                        $token = generarTokenRecuperacion();
                        $hashToken = hashTokenRecuperacion($token);

                        $pdo->beginTransaction();

                        $invalidar = $pdo->prepare(
                            'UPDATE recuperaciones_contrasena
                             SET usado_en = NOW()
                             WHERE ID_Administrador = ? AND usado_en IS NULL'
                        );
                        $invalidar->execute([$admin['ID_Administrador']]);

                        $guardar = $pdo->prepare(
                            'INSERT INTO recuperaciones_contrasena
                                (ID_Administrador, token_hash, expira_en)
                             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
                        );
                        $guardar->execute([$admin['ID_Administrador'], $hashToken]);
                        $pdo->commit();

                        $enlace = $urlBase . '/restablecerContrasena.php?token=' . rawurlencode($token);
                        if (!enviarCorreoRecuperacion($email, $enlace)) {
                            $marcarUsado = $pdo->prepare(
                                'UPDATE recuperaciones_contrasena SET usado_en = NOW() WHERE token_hash = ?'
                            );
                            $marcarUsado->execute([$hashToken]);
                        }
                    }
                }
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Solicitud de recuperación: ' . $exception->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recuperar contraseña - 9Eleven</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="header">
    <div class="logo"><a href="index.php" style="font-weight:bold; font-size:1.4rem;">9ELEVEN</a></div>
    <div class="usuario"><a href="index.php#login">Volver al inicio</a><div class="avatar"></div></div>
</header>

<div class="login-wrapper">
    <div class="login-caja">
        <h1>Recuperar contraseña</h1>

        <?php if ($error): ?>
            <div class="mensaje-error"><?= h($error) ?></div>
        <?php endif; ?>
        <?php if ($mensaje): ?>
            <div class="mensaje-ok"><?= h($mensaje) ?></div>
        <?php endif; ?>

        <form method="POST" action="solicitarRecuperacion.php">
            <?= csrfCampo() ?>
            <div class="form-grupo">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" required autocomplete="email">
            </div>
            <button type="submit" class="btn btn-rojo btn-ancho">Enviar enlace</button>
        </form>

        <div class="link-secundario"><a href="index.php#login">Volver al inicio de sesión</a></div>
    </div>
</div>

<footer class="footer">¿Algún problema, alguna cuestión? Contáctanos en alguna de nuestras redes sociales</footer>
</body>
</html>
