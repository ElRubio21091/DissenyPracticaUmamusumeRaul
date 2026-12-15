<?php
/**
 * Autor: Raul Rubio - Pt05
 * admin.php (controlador)
 * Gestión de usuarios para el administrador: listarlos y borrarlos.
 * Al borrar un usuario, sus personajes pasan a ser del admin que lo borra
 * (decisión justificada en el README: no se pierde contenido de la web).
 */

require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../modelo/usuarios.php';
require_once __DIR__ . '/perfil.php';   // CARPETA_AVATARES y borrarImagenSubida(), para borrar su foto de perfil

/** Datos que necesita la vista de gestión de usuarios. Solo para admins. */
function datosGestionUsuarios(): array
{
    exigirAdmin();
    try {
        return ['usuarios' => listarUsuarios(), 'error' => null];
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return ['usuarios' => [], 'error' => 'Could not load the users.'];
    }
}

/** Procesa el borrado de un usuario (solo admin, solo POST + CSRF). Siempre redirige. */
function procesarBorradoUsuario(): void
{
    exigirAdmin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValido()) {
        flash('error', 'Invalid request.');
        redirigir('admin_usuarios.php');
    }

    $id = (int) ($_POST['id'] ?? 0);

    // El admin no puede borrarse a sí mismo (además, el SQL nunca borra admins: AND admin = 0)
    if ($id === usuarioId()) {
        flash('error', 'You cannot delete your own account.');
        redirigir('admin_usuarios.php');
    }

    try {
        $avatar = avatarDeUsuario($id);   // se lee antes de borrar: después la fila ya no existe
        if (borrarUsuarioPasandoPersonajes($id, usuarioId())) {
            borrarImagenSubida($avatar, CARPETA_AVATARES);
            flash('ok', 'User deleted. Their characters now belong to you.');
        } else {
            flash('error', 'That user does not exist or is an administrator.');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('error', 'Could not delete the user.');
    }

    redirigir('admin_usuarios.php');
}