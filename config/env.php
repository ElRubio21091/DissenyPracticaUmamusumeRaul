<?php
/**
 * Autor: Raul Rubio - Pt05
 * env.php
 * Lectura del fichero .env (secretos y configuración que cambia según el entorno).
 * Lo usan la conexión a la BDD, el modo debug, el login con Google y el reCAPTCHA.
 * El .env no se sube a Git (.gitignore) y el .htaccess impide pedirlo desde el navegador.
 */

/**
 * Lee el fichero .env de la raíz del proyecto (formato CLAVE=valor).
 * Se lee una sola vez por petición. Devuelve null si la clave no existe o está vacía.
 */
function env(string $clave): ?string
{
    static $valores = null;

    if ($valores === null) {
        $valores = [];
        $ruta = __DIR__ . '/../.env';
        if (is_readable($ruta)) {
            foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
                $linea = trim($linea);
                // Comentarios y líneas sin "=" se ignoran
                if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $linea, 2);
                // Quita comillas opcionales: CLAVE="valor"
                $valores[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }

    $valor = $valores[$clave] ?? '';
    return $valor === '' ? null : $valor;
}
