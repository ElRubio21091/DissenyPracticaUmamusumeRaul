<?php
/**
 * Autor: Raul Rubio - Pt05
 * admin_usuarios.php
 * Gestión de usuarios (solo administradores): lista de usuarios y botón para borrarlos.
 * Al borrar un usuario, sus personajes pasan a ser del administrador.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/controlador/admin.php';

// datosGestionUsuarios() ya llama a exigirAdmin(): si no eres admin, no pasas de aquí
$d        = datosGestionUsuarios();
$usuarios = $d['usuarios'];

$title = 'Manage users · Umamusume: Pretty Derby';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<main id="main" tabindex="-1" class="mx-auto w-full max-w-5xl flex-1 px-4 pb-10 pt-10 sm:pt-[9vw]">
    <h1 class="text-2xl font-bold text-brand-pink">Manage users</h1>
    <p class="mt-2 text-sm">When you delete a user, their characters become yours. Administrators cannot be deleted.</p>

    <?php if ($d['error']): ?>
        <p class="mt-6 rounded-2xl border border-red-600 bg-red-100 px-4 py-2 text-sm font-bold text-red-800" role="alert"><?= e($d['error']) ?></p>
    <?php else: ?>
        <div class="mt-6 overflow-x-auto rounded-2xl border border-black bg-white">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Registered users</caption>
                <thead class="bg-brand-pink text-white">
                    <tr>
                        <th scope="col" class="px-4 py-2">Username</th>
                        <th scope="col" class="px-4 py-2">Email</th>
                        <th scope="col" class="px-4 py-2">Characters</th>
                        <th scope="col" class="px-4 py-2">Registered</th>
                        <th scope="col" class="px-4 py-2"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr class="border-t border-black/10">
                            <td class="px-4 py-2 font-bold">
                                <?= e($u['username']) ?>
                                <?php if ((int) $u['admin'] === 1): ?>
                                    <span class="ml-1 rounded-full bg-brand-blue px-2 py-0.5 text-xs text-white">Admin</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2"><?= e($u['email']) ?></td>
                            <td class="px-4 py-2"><?= (int) $u['personajes'] ?></td>
                            <td class="px-4 py-2"><?= e(date('d/m/Y', strtotime($u['data_registre']))) ?></td>
                            <td class="px-4 py-2 text-right">
                                <?php if ((int) $u['admin'] === 0): ?>
                                    <!-- Borrar: POST + CSRF. El botón no sale en los admins, pero la protección real está en el servidor -->
                                    <form action="admin_usuario_borrar.php" method="post"
                                          onsubmit="return confirm('Delete this user? Their characters will become yours.');">
                                        <?= campoCsrf() ?>
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" class="rounded-full border border-black bg-white px-3 py-0.5 text-xs font-bold text-red-600 hover:bg-red-50">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>