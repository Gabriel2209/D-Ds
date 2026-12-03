<?php

/** Inicia la sesión si todavía no está activa. */
function FNC_INICIAR_SESION(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/** Devuelve el token CSRF de la sesión actual y lo crea cuando hace falta. */
function FNC_OBTENER_TOKEN_CSRF(): string
{
    FNC_INICIAR_SESION();

    if (!isset($_SESSION['token_csrf']) || !is_string($_SESSION['token_csrf']) || $_SESSION['token_csrf'] === '') {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['token_csrf'];
}

/** Compara de forma segura el token recibido con el guardado en la sesión. */
function FNC_VALIDAR_TOKEN_CSRF($varTokenRecibido): bool
{
    FNC_INICIAR_SESION();
    $varTokenSesion = $_SESSION['token_csrf'] ?? '';

    return is_string($varTokenRecibido)
        && is_string($varTokenSesion)
        && $varTokenSesion !== ''
        && hash_equals($varTokenSesion, $varTokenRecibido);
}
