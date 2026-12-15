<?php
/**
 * Autor: Raul Rubio - Pt05
 * perfil.php (controlador)
 * Editar el perfil del usuario logueado: avatar, username y email.
 *  - Cuentas con contraseña: pueden cambiar avatar, username y email.
 *    Cambiar el email pide la contraseña actual: si alguien se deja la sesión abierta,
 *    otra persona no puede poner su propio email y quedarse con la cuenta.
 *  - Cuentas creadas con Google (sin contraseña): solo avatar y username; el email lo gestiona Google.
 * Siempre sobre usuarioId() (el de la sesión): nunca se acepta un id que venga del formulario.
 */

require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../modelo/usuarios.php';
require_once __DIR__ . '/validacions.php';
require_once __DIR__ . '/personajes.php';   // guardarImagenSubida(), borrarImagenSubida() y textoPost()

/** Carpeta (relativa a la raíz web) de las fotos de perfil. */
const CARPETA_AVATARES = 'uploads/avatars/';

/**
 * Procesa el formulario del perfil. Devuelve el estado para pintar la vista:
 *   ['errores' => [...], 'datos' => [...], 'esGoogle' => bool]
 * Si se guarda bien, redirige (POST → redirect → GET) y no vuelve.
 */
function procesarPerfil(): array
{
    $id = usuarioId();

    try {
        $usuario = obtenerUsuarioPerfil($id);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        die('The profile could not be loaded.');
    }
    if (!$usuario) {
        // El usuario de la sesión ya no existe (p. ej. lo ha borrado un admin)
        cerrarSesion();
        redirigir('login.php');
    }

    $esGoogle = $usuario['password_hash'] === null;
    $estado = [
        'errores'  => [],
        'datos'    => ['username' => $usuario['username'], 'email' => $usuario['email'], 'avatar' => $usuario['avatar']],
        'esGoogle' => $esGoogle,
    ];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $estado;
    }

    $username     = textoPost($_POST['username'] ?? '');
    // Las cuentas de Google no pueden cambiar el email: se ignora lo que llegue y se queda el actual
    $email        = $esGoogle ? $usuario['email'] : textoPost($_POST['email'] ?? '');
    $quitarAvatar = isset($_POST['quitar_avatar']);
    $archivo      = $_FILES['avatar'] ?? ['error' => UPLOAD_ERR_NO_FILE];

    $estado['datos']['username'] = $username;
    $estado['datos']['email']    = $email;

    if (!csrfValido()) {
        $estado['errores']['general'] = 'Form expired. Please try again.';
        return $estado;
    }

    $errores = [];
    if ($error = errorUsername($username)) {
        $errores['username'] = $error;
    }
    if ($error = errorEmail($email)) {
        $errores['email'] = $error;
    }
    if ($error = validarImagenSubida($archivo)) {
        $errores['avatar'] = $error;
    }

    // Cambiar el email pide la contraseña actual (strcasecmp: cambiar solo mayúsculas no cuenta)
    $cambiaEmail = strcasecmp($email, $usuario['email']) !== 0;
    if ($cambiaEmail && !isset($errores['email'])) {
        $actual = $_POST['password_actual'] ?? '';
        if (!is_string($actual) || !password_verify($actual, $usuario['password_hash'])) {
            $errores['password_actual'] = 'Enter your current password to change the email.';
        }
    }

    $nuevoAvatar = null;
    try {
        // Que no los use OTRO usuario (el propio no cuenta)
        if (!isset($errores['username']) && usernameOcupadoPorOtro($username, $id)) {
            $errores['username'] = 'That username is already taken.';
        }
        if (!isset($errores['email']) && $cambiaEmail && emailOcupadoPorOtro($email, $id)) {
            $errores['email'] = 'That email is already registered.';
        }

        if (!$errores) {
            // Avatar final: el nuevo si se ha subido; si no, ninguno si se ha marcado "Remove"; si no, el de antes
            $nuevoAvatar = guardarImagenSubida($archivo, CARPETA_AVATARES);
            $avatar = $nuevoAvatar ?? ($quitarAvatar ? null : $usuario['avatar']);

            actualizarPerfil($id, $username, $email, $avatar);

            // Ya guardado en la BDD: ahora sí se borra del disco el avatar antiguo si ya no se usa
            if ($usuario['avatar'] !== null && $avatar !== $usuario['avatar']) {
                borrarImagenSubida($usuario['avatar'], CARPETA_AVATARES);
            }
            cambiarNombreEnSesion($username);
            flash('ok', 'Your profile has been updated.');
            redirigir('perfil.php');
        }
    } catch (PDOException $e) {
        borrarImagenSubida($nuevoAvatar, CARPETA_AVATARES);   // no dejar la imagen nueva huérfana
        if ($e->getCode() === '23000') {
            // UNIQUE: otro usuario se ha quedado el mismo username o email justo a la vez
            $errores['general'] = 'That username or email already exists.';
        } else {
            error_log($e->getMessage());
            $errores['general'] = 'The profile could not be saved. Please try again later.';
        }
    } catch (RuntimeException $e) {
        error_log($e->getMessage());
        $errores['avatar'] = 'The image could not be saved.';
    }

    $estado['errores'] = $errores;
    return $estado;
}
