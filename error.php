<?php
/**
 * Autor: Raul Rubio - Pt05
 * error.php
 * Página de error 403 / 404 (la pone Apache con ErrorDocument, ver .htaccess).
 * Apache deja el código original en REDIRECT_STATUS. La URL del navegador sigue siendo la pedida
 * (p. ej. /umamusume/config/conexion.php), así que los enlaces y la imagen usan rutas absolutas
 * a la raíz del proyecto, calculadas a partir de la ruta de este fichero.
 */
require __DIR__ . '/includes/bootstrap.php';

$codigo = (int) ($_SERVER['REDIRECT_STATUS'] ?? 404);
if ($codigo !== 403) {
    $codigo = 404;   // pedida a mano (sin REDIRECT_STATUS) o cualquier otro caso: "no encontrada"
}
http_response_code($codigo);

$textos = [
    403 => ['Access denied', 'You do not have permission to see this page.'],
    404 => ['Page not found', 'The page you are looking for does not exist or has been moved.'],
];
[$titulo, $mensaje] = $textos[$codigo];

// Raíz del proyecto, p. ej. /ProjecteBackendDisseny/umamusume/
$raiz = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';

$title = $titulo . ' · Umamusume: Pretty Derby';
include __DIR__ . '/includes/head.php';
?>

<main id="main" tabindex="-1" class="flex flex-1 flex-col items-center justify-center gap-6 px-4 py-16 text-center">
    <img src="<?= e($raiz) ?>assets/img/logo.png" alt="Umamusume: Pretty Derby" class="h-20 w-auto">
    <p class="text-6xl font-bold text-brand-pink" aria-hidden="true"><?= $codigo ?></p>
    <h1 class="text-2xl font-bold"><?= e($titulo) ?></h1>
    <p class="text-sm"><?= e($mensaje) ?></p>
    <a href="<?= e($raiz) ?>index.php" class="rounded-full border border-black bg-brand-pink px-8 py-2 text-sm font-bold text-white hover:brightness-110">Back to Home</a>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
