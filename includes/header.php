<?php
/**
 * Autor: Raul Rubio - Pt04
 * header.php
 * Barra superior. Cambia según haya sesión iniciada o no.
 */
?>
<header class="relative z-20 bg-brand-blue">
    <div class="mx-auto flex max-w-7xl flex-col items-center gap-2 px-4 py-2 sm:min-h-14 sm:flex-row sm:justify-end sm:py-2">
        <!-- El logo sobresale por debajo de la barra azul en pantallas sm o mayores -->
        <!-- El logo no es un enlace: el botón "Home" ya lleva a index.php (evita el enlace redundante) -->
        <div class="block sm:absolute sm:left-1 sm:top-0">
            <?php $logoClass = 'h-auto !w-60 sm:!w-[clamp(260px,31.9vw,720px)]'; include __DIR__ . '/logo.php'; ?>
        </div>

        <nav aria-label="Main navigation" class="flex flex-wrap items-center justify-center gap-3 text-sm font-bold text-white">
            <a href="fan_letters.php" class="rounded-full border border-black bg-brand-pink px-6 py-2 hover:brightness-110">Fan letters</a>
            <a href="index.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'index.php' ? ' aria-current="page"' : '' ?> class="rounded-full border border-black bg-brand-pink px-8 py-2 hover:brightness-110">Home</a>

            <?php if (estaLogueado()): ?>
                <a href="personaje_form.php" class="rounded-full border border-black bg-brand-pink px-6 py-2 hover:brightness-110">New character</a>
                <?php if (esAdmin()): ?>
                    <!-- Solo los administradores ven este enlace (la página lo vuelve a comprobar en el servidor) -->
                    <a href="admin_usuarios.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'admin_usuarios.php' ? ' aria-current="page"' : '' ?> class="rounded-full border border-black bg-brand-pink px-6 py-2 hover:brightness-110">Manage users</a>
                <?php endif; ?>
                <!-- Nombre (y avatar) del usuario: enlace a su perfil. El texto oculto dice a dónde lleva sin quitar el nombre visible -->
                <a href="perfil.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'perfil.php' ? ' aria-current="page"' : '' ?> class="flex items-center gap-2 rounded-full px-2 py-1 hover:underline">
                    <?php if (asset_exists(avatarUsuario())): ?>
                        <img src="<?= e(avatarUsuario()) ?>" alt="" class="h-8 w-8 rounded-full border border-black bg-white object-cover">
                    <?php else: ?>
                        <span aria-hidden="true" class="flex h-8 w-8 items-center justify-center rounded-full border border-black bg-brand-pink uppercase"><?= e(mb_substr(usuarioNombre() ?? '?', 0, 1)) ?></span>
                    <?php endif; ?>
                    <span><span class="sr-only">My profile: </span><?= e(usuarioNombre()) ?></span>
                </a>
                <!-- Logout por POST + CSRF: un simple enlace permitiría cerrar sesión desde otra web -->
                <form action="logout.php" method="post">
                    <?= campoCsrf() ?>
                    <button type="submit" class="rounded-full border border-black bg-brand-pink px-6 py-2 font-bold hover:brightness-110">Logout</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="rounded-full border border-black bg-brand-pink px-6 py-2 hover:brightness-110">Login/Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
