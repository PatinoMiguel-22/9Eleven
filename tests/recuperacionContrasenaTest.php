<?php
require_once __DIR__ . '/../includes/recuperacionContrasena.php';

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$token = generarTokenRecuperacion();
$hash = hashTokenRecuperacion($token);
comprobar(strlen($token) === 64, 'El token debe contener 32 bytes en hexadecimal.');
comprobar(ctype_xdigit($token), 'El token debe ser hexadecimal.');
comprobar(strlen($hash) === 64 && $hash !== $token, 'Se debe almacenar un digest SHA-256, no el token.');
comprobar(hashTokenRecuperacion($token) === $hash, 'El mismo token debe producir el mismo digest.');
comprobar(hashTokenRecuperacion(generarTokenRecuperacion()) !== $hash, 'Los tokens generados deben ser distintos.');

comprobar(validarNuevaContrasena('', '') === 'Completa ambos campos.', 'Se deben exigir los dos campos.');
comprobar(validarNuevaContrasena('clave123', 'otra123') === 'Las contraseñas no coinciden.', 'Se deben rechazar confirmaciones distintas.');
comprobar(validarNuevaContrasena('abc', 'abc') === 'La contraseña debe tener al menos 6 caracteres.', 'Se deben rechazar contraseñas cortas.');
comprobar(validarNuevaContrasena('clave123', 'clave123') === null, 'Se debe aceptar una contraseña válida.');

fwrite(STDOUT, "Pruebas de recuperación de contraseña: OK\n");
