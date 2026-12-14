<?php
/**
 * Autor: Raul Rubio - Pt04
 * auth.php (controlador)
 * Lógica de registro, login y logout. Las vistas (login.php / register.php)
 * solo llaman a estas funciones y pintan el resultado.
 */

require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../modelo/usuarios.php';
require_once __DIR__ . '/validacions.php';
require_once __DIR__ . '/../config/recaptcha.php';

/** Con 3 fallos en los últimos 15 minutos (de ese usuario o desde esa IP) se pide el captcha. */
const INTENTOS_MAX     = 3;
const INTENTOS_MINUTOS = 15;

/** ¿Hay que pedir el captcha a este usuario / IP? */
function captchaNecesario(string $identificador, string $ip): bool
{
    return contarIntentosRecientes($identificador, $ip, INTENTOS_MINUTOS) >= INTENTOS_MAX;
}
/**
 * Procesa el registro. Devuelve el estado que necesita la vista:
 *  ['errores' => [...], 'datos' => ['username' => ..., 'email' => ...]]
 * Si todo va bien, redirige y no vuelve.
 * Los datos NO sensibles se devuelven para repoblar el formulario si hay errores.
 */
function procesarRegistro(): array
{
    $estado = ['errores' => [], 'datos' => ['username' => '', 'email' => '']];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $estado;
    }

    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password_confirm'] ?? '';

    $estado['datos'] = ['username' => $username, 'email' => $email];

    if (!csrfValido()) {
        $estado['errores']['general'] = 'Form expired. Please try again.';
        return $estado;
    }

    $errores = validarRegistro($username, $email, $password, $password2);

    // Comprobamos que el usuario no exista ya (solo si el formato es correcto)
    try {
        if (!isset($errores['username']) && existeUsername($username)) {
            $errores['username'] = 'That username is already taken.';
        }
        if (!isset($errores['email']) && existeEmail($email)) {
            $errores['email'] = 'That email is already registered.';
        }

        if (!$errores) {
            // La contraseña se guarda cifrada (hash con sal incluida), nunca en claro
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $id = crearUsuario($username, $email, $hash);
            } catch (PDOException $e) {
                // 23000 = violación de UNIQUE: dos registros simultáneos con el mismo dato
                if ($e->getCode() === '23000') {
                    $estado['errores']['general'] = 'That username or email already exists.';
                    return $estado;
                }
                throw $e;
            }
            loguearUsuario(['id' => $id, 'username' => $username]);
            flash('ok', 'Welcome, ' . $username . '! Your account has been created.');
            redirigir('index.php');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $errores['general'] = 'Registration could not be completed. Please try again later.';
    }

    $estado['errores'] = $errores;
    return $estado;
}

/**
 * Procesa el login. Devuelve ['errores' => [...], 'identificador' => '...'].
 * Si las credenciales son correctas, redirige y no vuelve.
 */
function procesarLogin(): array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';   // la IP real de la conexión (las cabeceras tipo X-Forwarded-For se pueden falsificar)

    // Si hay cookie con el último usuario, se usa para rellenar el campo
    $estado = [
        'errores'       => [],
        'identificador' => $_COOKIE[COOKIE_ULTIMO_USUARIO] ?? '',
        'recordar'      => false,
        'captcha'       => false,   // ¿la vista tiene que pintar el widget?
    ];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        try {
            $estado['captcha'] = captchaNecesario($estado['identificador'], $ip);
        } catch (PDOException $e) {
            error_log($e->getMessage());
        }
        return $estado;
    }

    $identificador = trim($_POST['identifier'] ?? '');
    $password      = $_POST['password'] ?? '';
    $estado['identificador'] = $identificador;
    $recordar = isset($_POST['remember']);   // checkbox: si no se marca, no llega
    $estado['recordar'] = $recordar;

    if (!csrfValido()) {
        $estado['errores']['general'] = 'Form expired. Please try again.';
        return $estado;
    }

    $errores = validarLogin($identificador, $password);

    if (!$errores) {
        try {
            if (captchaNecesario($identificador, $ip) && !recaptchaConfigurado()) {
                // Sin claves no se puede mostrar el captcha: se bloquea en vez de dejar pasar (fail closed)
                $errores['general'] = 'Too many failed attempts. Please wait ' . INTENTOS_MINUTOS . ' minutes and try again.';
            } elseif (captchaNecesario($identificador, $ip)
                      && !verificarRecaptcha($_POST['g-recaptcha-response'] ?? '', $ip)) {
                // Captcha pedido y no resuelto: ni siquiera se comprueba la contraseña
                $errores['general'] = 'Please confirm you are not a robot.';
            } else {
                $usuario = buscarUsuarioPorIdentificador($identificador);
                // Mismo mensaje si falla el usuario o la contraseña: no revelamos cuál de los dos es.
                // Las cuentas creadas con Google no tienen contraseña (NULL): solo pueden entrar con Google.
                if (!$usuario || $usuario['password_hash'] === null
                    || !password_verify($password, $usuario['password_hash'])) {
                    registrarIntentoFallido($identificador, $ip);
                    $errores['general'] = 'Incorrect username or password.';
                } else {
                    // Login correcto: se borran sus fallos, tanto si los hizo con el usuario como con el email
                    borrarIntentos($usuario['username']);
                    borrarIntentos($usuario['email']);
                    loguearUsuario($usuario);
                    if ($recordar) {
                        crearTokenRecordar((int) $usuario['id']);
                    }
                    flash('ok', 'Logged in. Hello, ' . $usuario['username'] . '!');
                    redirigir('index.php');
                }
            }
            // Para volver a pintar el formulario: ¿hace falta ya el captcha? (p. ej. tras el 3er fallo)
            $estado['captcha'] = captchaNecesario($identificador, $ip);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errores['general'] = 'Login failed. Please try again later.';
        }
    }

    $estado['errores'] = $errores;
    return $estado;
}

/** Procesa el logout (solo por POST con CSRF válido). */
function procesarLogout(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValido()) {
        cerrarSesion();
        // Tras destruir la sesión hay que abrir otra para poder dejar un mensaje
        iniciarSesion();
        flash('ok', 'You have logged out.');
    }
    redirigir('index.php');
}
