<?php
/**
 * Autor: Raul Rubio - Pt05
 * config.php
 * Configuración de la aplicación que NO es secreta (por eso va aquí y no en el .env, y sí se sube a Git):
 *  - WEBS_AUTORIZADAS: nombres con los que se puede entrar a la web (cabecera Host).
 *  - Modo debug: si se enseñan o no los errores de PHP en pantalla (APP_DEBUG del .env).
 * Lo carga includes/bootstrap.php al principio de cada página.
 */

require_once __DIR__ . '/env.php';   // env()

/**
 * Hosts permitidos. La cabecera Host la manda el navegador y un atacante la puede falsificar;
 * si el código la usa para construir URLs (p. ej. la de vuelta del login con Google),
 * se podría acabar enviando al usuario a otra web (Host header injection).
 * Para entrar con otro nombre o IP (p. ej. desde otra máquina), se añade aquí.
 */
const WEBS_AUTORIZADAS = ['localhost', '127.0.0.1'];

/** ¿Estamos en modo desarrollo? Solo si APP_DEBUG=1 en el .env. Por defecto, no. */
function modoDebug(): bool
{
    return env('APP_DEBUG') === '1';
}

/**
 * Errores: en pantalla solo en modo debug; siempre al log.
 * Enseñar errores en producción da pistas al atacante (rutas, consultas, versiones).
 * Complementa a display_errors=Off del php.ini (ver README): ini_set no puede ocultar
 * los errores de sintaxis del propio fichero, el php.ini sí.
 */
function configurarErrores(): void
{
    ini_set('display_errors', modoDebug() ? '1' : '0');
    ini_set('log_errors', '1');
}

/**
 * Corta la petición con 400 si el Host no está en WEBS_AUTORIZADAS.
 * Se quita el puerto (localhost:8080 → localhost) y se compara en minúsculas.
 */
function comprobarHost(): void
{
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    if (!in_array($host, WEBS_AUTORIZADAS, true)) {
        http_response_code(400);
        exit('Bad request.');
    }
}
