<?php
/**
 * Autor: Raul Rubio - Pt04
 * conexion.php
 * Crea y devuelve la conexión PDO. Se reutiliza en todas las consultas.
 * Las credenciales se leen del .env (DB_HOST, DB_NAME, DB_USER, DB_PASS). Si no están,
 * se usan las del enunciado (localhost, pt05_raul_rubio, root sin contraseña),
 * así el proyecto funciona igual en un XAMPP recién instalado.
 */

require_once __DIR__ . '/env.php';   // env()

function getConexion(): PDO
{
    // Estática: la conexión se abre una sola vez por petición
    static $conexion = null;

    if ($conexion === null) {
        try {
            $host    = env('DB_HOST') ?? 'localhost';
            $nombre  = env('DB_NAME') ?? 'pt05_raul_rubio';   // en minúsculas (case-sensitive: pt05 <> Pt05)
            $usuario = env('DB_USER') ?? 'root';
            $clave   = env('DB_PASS') ?? '';                  // env() devuelve null si está vacía → sin contraseña
            $conexion = new PDO(
                'mysql:host=' . $host . ';dbname=' . $nombre . ';charset=utf8mb4',
                $usuario,
                $clave
            );
            // Excepciones ante errores SQL, para que funcione el try...catch
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Resultados como array asociativo
            $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            // Prepared statements reales (no emulados)
            $conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            // Detalle técnico al log, mensaje genérico a pantalla
            error_log('Error de conexión: ' . $e->getMessage());
            die('Could not connect to the database.');
        }
    }

    return $conexion;
}
