<?php
/**
 * Autor: Raul Rubio - Pt04
 * usuarios.php (modelo)
 * Consultas sobre la tabla `usuaris`. Todas con Prepared Statements.
 */

require_once __DIR__ . '/../config/conexion.php';

/** Crea un usuario. Devuelve su id. Lanza PDOException si username/email ya existen. */
function crearUsuario(string $username, string $email, string $passwordHash): int
{
    $pdo  = getConexion();
    $stmt = $pdo->prepare(
        'INSERT INTO usuaris (username, email, password_hash) VALUES (:username, :email, :hash)'
    );
    $stmt->execute([':username' => $username, ':email' => $email, ':hash' => $passwordHash]);
    return (int) $pdo->lastInsertId();
}

/** ¿Existe ya ese nombre de usuario? (la colación utf8mb4_unicode_ci ya ignora mayúsculas) */
function existeUsername(string $username): bool
{
    $stmt = getConexion()->prepare('SELECT 1 FROM usuaris WHERE username = :u');
    $stmt->execute([':u' => $username]);
    return (bool) $stmt->fetchColumn();
}

/** ¿Existe ya ese email? */
function existeEmail(string $email): bool
{
    $stmt = getConexion()->prepare('SELECT 1 FROM usuaris WHERE email = :e');
    $stmt->execute([':e' => $email]);
    return (bool) $stmt->fetchColumn();
}

/* ---------- Perfil ---------- */

/**
 * Datos del perfil de un usuario. password_hash solo se usa en el servidor para
 * password_verify() (y para saber si es una cuenta solo de Google: NULL); nunca se imprime.
 */
function obtenerUsuarioPerfil(int $id): array|false
{
    $stmt = getConexion()->prepare('SELECT id, username, email, password_hash, avatar FROM usuaris WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

/** ¿Usa OTRO usuario ese username? (al editar el perfil, el propio no cuenta como repetido) */
function usernameOcupadoPorOtro(string $username, int $id): bool
{
    $stmt = getConexion()->prepare('SELECT 1 FROM usuaris WHERE username = :u AND id <> :id');
    $stmt->execute([':u' => $username, ':id' => $id]);
    return (bool) $stmt->fetchColumn();
}

/** ¿Usa OTRO usuario ese email? */
function emailOcupadoPorOtro(string $email, int $id): bool
{
    $stmt = getConexion()->prepare('SELECT 1 FROM usuaris WHERE email = :e AND id <> :id');
    $stmt->execute([':e' => $email, ':id' => $id]);
    return (bool) $stmt->fetchColumn();
}

/** Guarda username, email y avatar. Lanza PDOException (23000) si el UNIQUE detecta un duplicado. */
function actualizarPerfil(int $id, string $username, string $email, ?string $avatar): void
{
    $stmt = getConexion()->prepare('UPDATE usuaris SET username = :u, email = :e, avatar = :a WHERE id = :id');
    $stmt->execute([':u' => $username, ':e' => $email, ':a' => $avatar, ':id' => $id]);
}

/** Solo la ruta del avatar (para la cabecera, y para borrar el fichero al borrar el usuario). */
function avatarDeUsuario(int $id): ?string
{
    $stmt = getConexion()->prepare('SELECT avatar FROM usuaris WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $avatar = $stmt->fetchColumn();
    return is_string($avatar) ? $avatar : null;
}

/** Busca un usuario por username O email (el login admite ambos). */
function buscarUsuarioPorIdentificador(string $identificador): array|false
{
    $stmt = getConexion()->prepare(
        'SELECT id, username, email, password_hash FROM usuaris WHERE username = :i1 OR email = :i2 LIMIT 1'
    );
    $stmt->execute([':i1' => $identificador, ':i2' => $identificador]);
    return $stmt->fetch();
}

/* ---------- Login con Google (OAuth) ---------- */

/** Busca el usuario vinculado a una cuenta de Google (por su "sub"). */
function buscarUsuarioPorGoogleId(string $googleId): array|false
{
    $stmt = getConexion()->prepare('SELECT id, username, email FROM usuaris WHERE google_id = :g LIMIT 1');
    $stmt->execute([':g' => $googleId]);
    return $stmt->fetch();
}

/** Busca un usuario solo por email (para vincular una cuenta local existente con Google). */
function buscarUsuarioPorEmail(string $email): array|false
{
    $stmt = getConexion()->prepare('SELECT id, username, email, google_id FROM usuaris WHERE email = :e LIMIT 1');
    $stmt->execute([':e' => $email]);
    return $stmt->fetch();
}

/** Vincula una cuenta local existente con su cuenta de Google. */
function vincularGoogleId(int $usuarioId, string $googleId): void
{
    $stmt = getConexion()->prepare('UPDATE usuaris SET google_id = :g WHERE id = :id');
    $stmt->execute([':g' => $googleId, ':id' => $usuarioId]);
}

/**
 * Crea un usuario que entra con Google. No tiene contraseña local
 * (password_hash = NULL), así que solo podrá entrar con Google.
 */
function crearUsuarioGoogle(string $username, string $email, string $googleId): int
{
    $pdo  = getConexion();
    $stmt = $pdo->prepare(
        'INSERT INTO usuaris (username, email, password_hash, google_id) VALUES (:u, :e, NULL, :g)'
    );
    $stmt->execute([':u' => $username, ':e' => $email, ':g' => $googleId]);
    return (int) $pdo->lastInsertId();
}

/* ---------- Administración ---------- */

/** Consulta en la BDD, no en la sesión. Así si le quito admin a alguien en esa misma sesion se le va a quitar */
function esUsuarioAdmin(int $usuarioId): bool
{
    $stmt = getConexion()->prepare('SELECT admin FROM usuaris WHERE id = :id');
    $stmt->execute([':id' => $usuarioId]);
    return (int) $stmt->fetchColumn() === 1;
}

/**
 * Todos los usuarios con cuántos personajes tiene cada uno.
 * LEFT JOIN: también salen los usuarios sin personajes (con 0).
 * Primero los admins y después por nombre.
 */
function listarUsuarios(): array
{
    $sql = 'SELECT u.id, u.username, u.email, u.admin, u.data_registre,
                   COUNT(a.id) AS personajes
            FROM usuaris u
            LEFT JOIN articles a ON a.usuari_id = u.id
            GROUP BY u.id, u.username, u.email, u.admin, u.data_registre
            ORDER BY u.admin DESC, u.username ASC';
    $stmt = getConexion()->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Borra un usuario y sus personajes pasan a ser del admin (decisión justificada en el README).
 * Todo en una transacción: o se hacen los dos pasos o ninguno.
 * AND admin = 0: un administrador nunca se puede borrar, aunque se fuerce la petición.
 * Devuelve true si se borró.
 */
function borrarUsuarioPasandoPersonajes(int $usuarioId, int $adminId): bool
{
    $pdo = getConexion();
    $pdo->beginTransaction();
    try {
        // 1. Primero se pasan los personajes al admin. Si se borrara antes el usuario,
        //    el ON DELETE CASCADE se llevaría sus personajes por delante.
        $stmt = $pdo->prepare('UPDATE articles SET usuari_id = :admin WHERE usuari_id = :u');
        $stmt->execute([':admin' => $adminId, ':u' => $usuarioId]);

        // 2. Después se borra el usuario (nunca un admin)
        $stmt = $pdo->prepare('DELETE FROM usuaris WHERE id = :u AND admin = 0');
        $stmt->execute([':u' => $usuarioId]);

        // Si no se borró nada (no existe o era admin), se deshace también el paso 1
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return false;
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}


/* ---------- Remember me---------- */

/**
 * Guarda un token "Remember me" que caduca dentro de $dias días.
 * La fecha la calcula MySQL (NOW() + INTERVAL) y también se compara con NOW() al buscar:
 * así se usa siempre el mismo reloj y la zona horaria de PHP no influye.
 */
function guardarTokenRecordar(int $usuarioId, string $selector, string $validatorHash, int $dias): void
{
    $stmt = getConexion()->prepare(
        'INSERT INTO remember_tokens (usuari_id, selector, validator_hash, expira)
         VALUES (:u, :s, :h, NOW() + INTERVAL :d DAY)'
    );
    $stmt->execute([':u' => $usuarioId, ':s' => $selector, ':h' => $validatorHash, ':d' => $dias]);
}

/**
 * Busca un token NO caducado por su selector, junto con los datos del usuario
 * que necesita loguearUsuario() (id y username). null si no existe o ha caducado.
 */
function buscarTokenRecordar(string $selector): ?array
{
    $stmt = getConexion()->prepare(
        'SELECT t.validator_hash, u.id, u.username
         FROM remember_tokens t
         JOIN usuaris u ON u.id = t.usuari_id
         WHERE t.selector = :s AND t.expira > NOW()'
    );
    $stmt->execute([':s' => $selector]);
    return $stmt->fetch() ?: null;
}

/** Borra un token (al usarlo, porque se cambia por uno nuevo, o al hacer logout). */
function borrarTokenRecordar(string $selector): void
{
    $stmt = getConexion()->prepare('DELETE FROM remember_tokens WHERE selector = :s');
    $stmt->execute([':s' => $selector]);
}

/** Limpieza: borra los tokens caducados, para que la tabla no crezca sin fin. */
function borrarTokensCaducados(): void
{
    $stmt = getConexion()->prepare('DELETE FROM remember_tokens WHERE expira <= NOW()');
    $stmt->execute();
}


/* ---------- Intentos de login fallidos (reCAPTCHA) ---------- */

/** Guarda un intento fallido (la fecha la pone MySQL) y, de paso, limpia los de hace más de 1 día. */
function registrarIntentoFallido(string $identificador, string $ip): void
{
    $pdo = getConexion();
    $pdo->prepare('INSERT INTO login_intentos (identificador, ip) VALUES (:i, :ip)')
        ->execute([':i' => $identificador, ':ip' => $ip]);
    $pdo->prepare('DELETE FROM login_intentos WHERE fecha < NOW() - INTERVAL 1 DAY')
        ->execute();
}

/**
 * Fallos recientes (últimos $minutos) de ese usuario O desde esa IP, sumados.
 * - Por usuario: protege una cuenta aunque el atacante cambie de IP.
 * - Por IP: frena a quien va probando muchas cuentas distintas desde el mismo sitio.
 */
function contarIntentosRecientes(string $identificador, string $ip, int $minutos): int
{
    $stmt = getConexion()->prepare(
        'SELECT COUNT(*) FROM login_intentos
         WHERE (identificador = :i OR ip = :ip) AND fecha > NOW() - INTERVAL :m MINUTE'
    );
    $stmt->execute([':i' => $identificador, ':ip' => $ip, ':m' => $minutos]);
    return (int) $stmt->fetchColumn();
}

/**
 * Al entrar bien, se borran los fallos de ESE usuario (no los de la IP: si no, un atacante
 * podría entrar con su propia cuenta para poner a cero el contador de su IP y seguir probando).
 */
function borrarIntentos(string $identificador): void
{
    $stmt = getConexion()->prepare('DELETE FROM login_intentos WHERE identificador = :i');
    $stmt->execute([':i' => $identificador]);
}