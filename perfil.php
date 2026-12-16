<?php
/**
 * Autor: Raul Rubio - Pt05
 * perfil.php
 * "My profile": el usuario logueado edita su avatar, username y email
 * (la lógica está en controlador/perfil.php). Los campos salen rellenados con sus datos actuales.
 * Mismo estilo que el formulario de personaje: etiquetas a la izquierda, todo alineado a un borde.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/controlador/perfil.php';

exigirLogin();
$estado   = procesarPerfil();
$errores  = $estado['errores'];
$datos    = $estado['datos'];
$esGoogle = $estado['esGoogle'];
$hayAvatar = asset_exists($datos['avatar']);

$title = 'My profile · Umamusume: Pretty Derby';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';

// Estilos repetidos (Tailwind), los mismos que en personaje_form.php
$filaClass  = 'sm:grid sm:grid-cols-[7rem_17rem] sm:items-center sm:gap-x-3';
$labelClass = 'mb-1 block px-3 text-xs font-bold sm:mb-0 sm:px-0 sm:text-right';
$inputClass = 'w-full rounded-full border border-black bg-white px-4 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-pink';
$ayudaClass = 'mt-1 px-3 text-[11px] text-gray-600';
// Columna de 24.75rem (7 + 0.75 + 17) centrada; .sangria empieza donde empiezan las cajas
$columna = 'mx-auto w-full max-w-sm sm:w-[24.75rem] sm:max-w-none';
$sangria = 'sm:pl-[7.75rem]';
?>

<main id="main" tabindex="-1" class="mx-auto w-full max-w-5xl flex-1 px-4 pb-10 pt-8 sm:pt-6">
    <h1 class="<?= $columna ?> <?= $sangria ?> text-2xl font-bold">MY PROFILE</h1>

    <form id="form-perfil" action="perfil.php" method="post" enctype="multipart/form-data" class="<?= $columna ?> mt-5 space-y-4" novalidate>
        <?= campoCsrf() ?>

        <?php if (!empty($errores['general'])): ?>
            <div class="<?= $sangria ?>">
                <p class="rounded-2xl border border-red-600 bg-red-100 px-4 py-2 text-xs font-bold text-red-800" role="alert"><?= e($errores['general']) ?></p>
            </div>
        <?php endif; ?>

        <!-- Avatar actual (o la inicial) y la casilla para quitarlo, encima y alineados con los campos -->
        <div class="<?= $sangria ?> flex items-center gap-3 px-3 sm:px-0">
            <img id="avatar-preview" alt="Avatar preview"
                 <?= $hayAvatar ? 'src="' . e($datos['avatar']) . '"' : 'hidden' ?>
                 class="h-20 w-20 rounded-full border border-black bg-white object-cover">
            <span id="avatar-inicial" aria-hidden="true" <?= $hayAvatar ? 'hidden' : '' ?>
                  class="flex h-20 w-20 items-center justify-center rounded-full border border-black bg-brand-pink text-3xl font-bold uppercase text-white"><?= e(mb_substr($datos['username'] !== '' ? $datos['username'] : (usuarioNombre() ?? '?'), 0, 1)) ?></span>
            <?php if ($hayAvatar): ?>
                <label class="flex items-center gap-1 text-xs font-bold">
                    <input type="checkbox" name="quitar_avatar" value="1" id="quitar-avatar" class="h-3.5 w-3.5 accent-brand-pink">
                    Remove avatar
                </label>
            <?php endif; ?>
        </div>

        <!-- Fila con dos líneas de rejilla: etiqueta y campo en la 1ª (centrados entre sí),
             ayuda y error en la 2ª, bajo el campo (col-start-2). Así la ayuda no descentra la etiqueta. -->
        <div class="<?= $filaClass ?>">
            <label for="avatar" class="<?= $labelClass ?>">Avatar:</label>
            <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-ayuda"
                   class="w-full rounded-full border border-black bg-white py-1 pl-1 pr-3 text-xs file:mr-3 file:rounded-full file:border-0 file:bg-brand-pink file:px-4 file:py-1 file:font-bold file:text-white">
            <div class="sm:col-start-2">
                <p id="avatar-ayuda" class="<?= $ayudaClass ?>">JPG, PNG or WEBP, max 2 MB.</p>
                <?= errorCampo($errores, 'avatar') ?>
            </div>
        </div>

        <div class="<?= $filaClass ?>">
            <label for="username" class="<?= $labelClass ?>">Username:</label>
            <div>
                <input id="username" name="username" type="text" maxlength="30" required autocomplete="username"
                       value="<?= e($datos['username']) ?>" class="<?= $inputClass ?>">
                <?= errorCampo($errores, 'username') ?>
            </div>
        </div>

        <?php if ($esGoogle): ?>
            <!-- Cuenta creada con Google: no tiene contraseña y el email lo gestiona Google -->
            <p class="<?= $sangria ?> <?= $ayudaClass ?> sm:px-0">You signed up with Google: your email is managed by your Google account.</p>
        <?php else: ?>
            <div class="<?= $filaClass ?>">
                <label for="email" class="<?= $labelClass ?>">Email:</label>
                <div>
                    <input id="email" name="email" type="email" maxlength="100" required autocomplete="email"
                           value="<?= e($datos['email']) ?>" class="<?= $inputClass ?>">
                    <?= errorCampo($errores, 'email') ?>
                </div>
            </div>
            <div class="<?= $filaClass ?>">
                <label for="password_actual" class="<?= $labelClass ?>">Current password:</label>
                <!-- Nunca se rellena: las contraseñas no se devuelven al navegador -->
                <input id="password_actual" name="password_actual" type="password" autocomplete="current-password"
                       aria-describedby="password-ayuda" class="<?= $inputClass ?>">
                <div class="sm:col-start-2">
                    <p id="password-ayuda" class="<?= $ayudaClass ?>">Only needed if you change your email.</p>
                    <?= errorCampo($errores, 'password_actual') ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="<?= $sangria ?> flex items-center gap-4 pt-4">
            <button type="submit" class="rounded-full border border-black bg-brand-pink px-10 py-1.5 text-sm font-bold text-white hover:brightness-110">Save changes</button>
            <a href="index.php" class="text-xs font-bold text-brand-pink hover:underline">Cancel</a>
        </div>
    </form>
</main>

<style>
    /* El atributo hidden tiene que ganar a clases de Tailwind como "flex" */
    [hidden] { display: none !important; }
</style>
<script src="assets/js/input_fichero.js"></script>
<script src="assets/js/perfil.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
