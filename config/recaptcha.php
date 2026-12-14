<?php
/**
 * Autor: Raul Rubio
 * recaptcha.php
 * reCAPTCHA v2 ("No soy un robot") que se pide en el login tras 3 intentos fallidos.
 *  - Clave del SITIO (pública): va en el HTML para pintar el widget.
 *  - Clave SECRETA (privada): solo la usa el servidor para preguntar a Google si el token es válido.
 * Las dos se leen del .env (ignorado por Git).
 */

require_once __DIR__ . '/oauth.php';   // env() y httpJson()

const RECAPTCHA_VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

/** ¿Están las dos claves en el .env? */
function recaptchaConfigurado(): bool
{
    return env('RECAPTCHA_SITE_KEY') !== null && env('RECAPTCHA_SECRET_KEY') !== null;
}

/** Clave pública, para el atributo data-sitekey del widget. */
function recaptchaSiteKey(): string
{
    return env('RECAPTCHA_SITE_KEY') ?? '';
}

/**
 * Pregunta a Google si el token del widget es válido.
 * Si no hay token, no hay claves o Google no responde, devuelve false
 * ("fail closed": ante la duda, NO se deja pasar).
 */
function verificarRecaptcha(string $token, string $ip): bool
{
    if ($token === '' || !recaptchaConfigurado()) {
        return false;
    }

    try {
        $respuesta = httpJson(RECAPTCHA_VERIFY_URL, [
            'secret'   => env('RECAPTCHA_SECRET_KEY'),
            'response' => $token,
            'remoteip' => $ip,
        ]);
        return ($respuesta['success'] ?? false) === true;
    } catch (Throwable $e) {
        error_log('reCAPTCHA: ' . $e->getMessage());
        return false;
    }
}