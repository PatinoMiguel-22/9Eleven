<?php

/** Genera el token secreto que se envía al usuario (nunca se guarda directamente). */
function generarTokenRecuperacion(): string
{
    return bin2hex(random_bytes(32));
}

/** Devuelve el digest que se almacena en la base de datos. */
function hashTokenRecuperacion(string $token): string
{
    return hash('sha256', $token);
}

/** Comprueba las reglas compartidas por el formulario y el servidor. */
function validarNuevaContrasena(string $contrasena, string $confirmacion): ?string
{
    if ($contrasena === '' || $confirmacion === '') {
        return 'Completa ambos campos.';
    }

    if ($contrasena !== $confirmacion) {
        return 'Las contraseñas no coinciden.';
    }

    if (strlen($contrasena) < 6) {
        return 'La contraseña debe tener al menos 6 caracteres.';
    }

    return null;
}
