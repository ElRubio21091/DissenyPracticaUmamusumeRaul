<?php
/**
 * Autor: Raul Rubio - Pt04
 * bootstrap.php
 * Se incluye al principio de cada página: configuración, helpers + sesión arrancada.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/sesion.php';

// Antes que nada: errores fuera de la pantalla y solo hosts autorizados
configurarErrores();
comprobarHost();

iniciarSesion();
