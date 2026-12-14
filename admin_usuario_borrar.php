<?php
/**
 * Autor: Raul Rubio - Pt05
 * admin_usuario_borrar.php
 * Borra un usuario (solo admin, solo POST + CSRF). Sin vista: siempre redirige.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/controlador/admin.php';

procesarBorradoUsuario();