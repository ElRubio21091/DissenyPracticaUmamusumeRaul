<?php
/**
 * Autor: Raul Rubio - Pt04
 * personaje_form.php
 * Un único formulario para crear (sin ?id) y editar (?id=N) un personaje.
 * Solo accesible con sesión iniciada; solo el autor puede editar.
 *
 * Diseño: primero solo lo obligatorio, centrado. "Additional info" abre a la derecha
 * los datos opcionales y "Additional outfits" abre debajo los outfits, de uno en uno.
 * Mejora progresiva: sin JavaScript se ve todo abierto y el formulario funciona igual
 * (el JS solo esconde/enseña bloques; los campos que se envían son siempre los mismos).
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/controlador/personajes.php';

// El id viene por GET al abrir el formulario y por un campo oculto al enviarlo
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

$estado   = procesarFormularioPersonaje($id);
$errores  = $estado['errores'];
$datos    = $estado['datos'];
$editando = $estado['editando'];
$outfits  = $estado['outfits'];   // outfits ya guardados (solo al editar)
$nuevos   = $estado['nuevos'];    // huecos para añadir outfits

/** ¿Hay algún error cuya clave empiece por alguno de estos prefijos? */
function hayErrorEn(array $errores, array $prefijos): bool
{
    foreach (array_keys($errores) as $clave) {
        foreach ($prefijos as $p) {
            if (str_starts_with($clave, $p)) {
                return true;
            }
        }
    }
    return false;
}

// "Additional info" sale abierto si ya tiene datos (al editar) o si alguno de sus campos tiene un error
$camposInfo = ['frase', 'anniversary', 'height', 'weight'];
$abrirInfo  = hayErrorEn($errores, $camposInfo);
foreach ($camposInfo as $c) {
    if ((string) ($datos[$c] ?? '') !== '') {
        $abrirInfo = true;
    }
}

// Huecos nuevos disponibles: 3 por envío, sin pasar del máximo total de outfits
$maxNuevos = max(0, min(OUTFITS_NUEVOS_POR_FORM, OUTFITS_MAX - count($outfits)));

// "Additional outfits" sale abierto si hay outfits guardados, errores o huecos ya escritos
$abrirOutfits = $outfits || hayErrorEn($errores, ['outfit', 'new_']);
foreach ($nuevos as $n) {
    if ($n['nom'] !== '') {
        $abrirOutfits = true;
    }
}

$title = ($editando ? 'Edit character' : 'New character') . ' · Umamusume: Pretty Derby';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';

// Estilos repetidos (Tailwind)
$filaClass   = 'sm:grid sm:grid-cols-[7rem_17rem] sm:items-center sm:gap-x-3';
$labelClass  = 'mb-1 block px-3 text-xs font-bold sm:mb-0 sm:px-0 sm:text-right';
$inputClass  = 'w-full rounded-full border border-black bg-white px-4 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-pink';
$fileClass   = 'w-full rounded-full border border-black bg-white py-1 pl-1 pr-3 text-xs file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-brand-pink file:px-4 file:py-1 file:text-xs file:font-bold file:text-white';
$ayudaClass  = 'mt-1 px-3 text-[11px] text-gray-600';
$botonClass  = 'rounded-full border border-black bg-white px-4 py-1 text-xs font-bold hover:bg-brand-pink/10 disabled:cursor-not-allowed disabled:opacity-50';
$botonLilaClass = 'rounded-full border border-black bg-brand-pink px-4 py-1 text-xs font-bold text-white hover:brightness-110';
$tarjetaClass = 'flex w-36 flex-col items-center gap-1 rounded-2xl border border-black bg-white p-2 text-center';
?>

<main id="main" tabindex="-1" class="mx-auto w-full max-w-5xl flex-1 px-4 pb-10 pt-10 sm:pt-[5vw]">
    <h1 class="columna-form columna-fija sangria text-2xl font-bold"><?= $editando ? 'EDIT CHARACTER' : 'NEW CHARACTER' ?></h1>

    <form id="form-personaje" action="personaje_form.php" method="post" enctype="multipart/form-data" class="mt-8" novalidate>
        <?= campoCsrf() ?>
        <?php if ($editando): ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
        <?php endif; ?>

        <?php if (!empty($errores['general'])): ?>
            <div class="columna-form sangria mb-6">
                <p class="rounded-2xl border border-red-600 bg-red-100 px-4 py-2 text-xs font-bold text-red-800" role="alert"><?= e($errores['general']) ?></p>
            </div>
        <?php endif; ?>

        <!-- Bloques de datos. La columna se ensancha al abrir "Additional info" (en pantalla grande se ponen
             uno al lado del otro) y, como está centrada, el bloque obligatorio se desliza a la izquierda -->
        <div class="columna-form flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-12">

            <!-- Obligatorios -->
            <div class="w-full max-w-sm space-y-3 sm:w-auto sm:max-w-none">
                <div class="<?= $filaClass ?>">
                    <label for="titol" class="<?= $labelClass ?>">Name:</label>
                    <div>
                        <input id="titol" name="titol" type="text" maxlength="100" required value="<?= e($datos['titol']) ?>" class="<?= $inputClass ?>">
                        <?= errorCampo($errores, 'titol') ?>
                    </div>
                </div>
                <div class="<?= $filaClass ?>">
                    <label for="va" class="<?= $labelClass ?>">Voice actor:</label>
                    <div>
                        <input id="va" name="va" type="text" maxlength="100" required value="<?= e($datos['va']) ?>" class="<?= $inputClass ?>">
                        <?= errorCampo($errores, 'va') ?>
                    </div>
                </div>
                <div class="<?= $filaClass ?> sm:items-start">
                    <label for="cos" class="<?= $labelClass ?> sm:pt-2">Description:</label>
                    <div>
                        <textarea id="cos" name="cos" rows="4" maxlength="5000" required
                                  class="w-full rounded-2xl border border-black bg-white px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-pink"><?= e($datos['cos']) ?></textarea>
                        <?= errorCampo($errores, 'cos') ?>
                    </div>
                </div>
                <div class="<?= $filaClass ?> sm:items-start">
                    <label for="imatge" class="<?= $labelClass ?> sm:pt-1.5">Main IMG:</label>
                    <div>
                        <input id="imatge" name="imatge" type="file" accept="image/jpeg,image/png,image/webp"
                               aria-describedby="imatge-ayuda" class="<?= $fileClass ?>">
                        <p id="imatge-ayuda" class="<?= $ayudaClass ?>">
                            Shown on the home page. JPG, PNG or WEBP, max 2 MB.<?= $editando ? ' Leave empty to keep the current one.' : '' ?>
                        </p>
                        <?= errorCampo($errores, 'imatge') ?>
                        <!-- Vista previa: la imagen actual al editar, o la que se acaba de elegir (la pone el JS) -->
                        <?php $hayImagen = $editando && asset_exists($datos['imatge'] ?? null); ?>
                        <img id="imatge-preview" alt="Main image preview"
                             <?= $hayImagen ? 'src="' . e($datos['imatge']) . '"' : 'hidden' ?>
                             class="mt-2 ml-3 h-24 w-auto rounded-xl border border-black bg-white">
                    </div>
                </div>
                <div class="<?= $filaClass ?>">
                    <span aria-hidden="true"></span>
                    <!-- Sin JS el botón no sale (atributo hidden) y la columna de la derecha se ve siempre -->
                    <button type="button" id="toggle-info" class="<?= $botonLilaClass ?> justify-self-start"
                            aria-controls="bloque-info" aria-expanded="<?= $abrirInfo ? 'true' : 'false' ?>" hidden>
                        <span data-signo><?= $abrirInfo ? '−' : '+' ?></span> Additional info
                    </button>
                </div>
            </div>

            <!-- Opcionales ("Additional info") -->
            <div id="bloque-info" data-abierto="<?= $abrirInfo ? '1' : '0' ?>" class="anim-aparecer w-full max-w-sm space-y-3 sm:w-auto sm:max-w-none">
                <div class="<?= $filaClass ?>">
                    <label for="frase" class="<?= $labelClass ?>">Quote:</label>
                    <div>
                        <input id="frase" name="frase" type="text" maxlength="255" value="<?= e($datos['frase']) ?>" class="<?= $inputClass ?>">
                        <?= errorCampo($errores, 'frase') ?>
                    </div>
                </div>
                <div class="<?= $filaClass ?>">
                    <label for="anniversary" class="<?= $labelClass ?>">Birthday:</label>
                    <div>
                        <input id="anniversary" name="anniversary" type="text" maxlength="30" placeholder="e.g. May 22" value="<?= e($datos['anniversary']) ?>" class="<?= $inputClass ?>">
                        <?= errorCampo($errores, 'anniversary') ?>
                    </div>
                </div>
                <div class="<?= $filaClass ?>">
                    <label for="height" class="<?= $labelClass ?>">Height:</label>
                    <div>
                        <input id="height" name="height" type="number" inputmode="numeric" min="50" max="300" placeholder="cm (50 to 300)"
                               value="<?= e((string) $datos['height']) ?>" class="<?= $inputClass ?>">
                        <?= errorCampo($errores, 'height') ?>
                    </div>
                </div>
                <div class="<?= $filaClass ?>">
                    <label for="weight" class="<?= $labelClass ?>">Weight:</label>
                    <div>
                        <input id="weight" name="weight" type="text" maxlength="150" value="<?= e($datos['weight']) ?>" class="<?= $inputClass ?>">
                        <?= errorCampo($errores, 'weight') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Outfits ("Additional outfits"): el botón alineado con los campos y el bloque debajo, a todo el ancho -->
        <div class="columna-form columna-fija sangria mt-8">
            <button type="button" id="toggle-outfits" class="<?= $botonLilaClass ?>"
                    aria-controls="bloque-outfits" aria-expanded="<?= $abrirOutfits ? 'true' : 'false' ?>" hidden>
                <span data-signo><?= $abrirOutfits ? '−' : '+' ?></span> Additional outfits
            </button>
        </div>

        <section id="bloque-outfits" data-abierto="<?= $abrirOutfits ? '1' : '0' ?>" aria-labelledby="titulo-outfits"
                 class="anim-aparecer mx-auto mt-4 w-full max-w-3xl rounded-3xl border border-black p-5">
            <h2 id="titulo-outfits" class="text-center text-sm font-bold text-brand-pink">Outfits</h2>
            <p class="mt-1 text-center text-[11px] text-gray-600">Each outfit is a slide in the character's carousel. JPG, PNG or WEBP, max 2 MB each.</p>
            <?= errorCampo($errores, 'outfits') ?>

            <!-- Tarjetas (guardados + nuevos ya rellenados). El hueco que se está rellenando ocupa toda la fila, al final -->
            <div id="lista-outfits" class="mt-4 flex flex-wrap justify-center gap-3">

                <?php foreach ($outfits as $oid => $o):
                    $oid = (int) $oid;
                    $errorEste = !empty($errores['outfit_nom_' . $oid]) || !empty($errores['outfit_img_' . $oid]); ?>
                    <!-- Outfit guardado. has-[:checked]: si se marca "Remove", la tarjeta se ve apagada y tachada (sin JS) -->
                    <div class="<?= $tarjetaClass ?> has-[:checked]:opacity-50 has-[:checked]:line-through" data-guardado>
                        <?php if (asset_exists($o['imatge'])): ?>
                            <img src="<?= e($o['imatge']) ?>" alt="" class="h-24 w-full object-contain">
                        <?php endif; ?>
                        <p class="w-full truncate text-xs font-bold" data-nombre><?= e($o['nom']) ?></p>
                        <div class="flex items-center gap-2 text-[11px] font-bold">
                            <button type="button" class="text-brand-pink hover:underline" data-editar
                                    aria-controls="panel-outfit-<?= $oid ?>" aria-expanded="<?= $errorEste ? 'true' : 'false' ?>" hidden>
                                Edit<span class="sr-only"> outfit <?= e($o['nom']) ?></span>
                            </button>
                            <label class="flex items-center gap-1">
                                <input type="checkbox" name="outfit_del[<?= $oid ?>]" value="1" <?= $o['borrar'] ? 'checked' : '' ?> class="h-3.5 w-3.5 accent-brand-pink">
                                Remove<span class="sr-only"> outfit <?= e($o['nom']) ?></span>
                            </label>
                        </div>
                        <!-- Panel para cambiar nombre o imagen (sin JS siempre visible) -->
                        <div id="panel-outfit-<?= $oid ?>" data-panel data-abierto="<?= $errorEste ? '1' : '0' ?>" class="w-full space-y-2 text-left">
                            <div>
                                <label for="outfit-nom-<?= $oid ?>" class="mb-1 block px-2 text-[11px] font-bold">Name</label>
                                <input id="outfit-nom-<?= $oid ?>" name="outfit_nom[<?= $oid ?>]" type="text" maxlength="100" value="<?= e($o['nom']) ?>" class="<?= $inputClass ?> px-3 text-xs">
                                <?= errorCampo($errores, 'outfit_nom_' . $oid) ?>
                            </div>
                            <div>
                                <label for="outfit-img-<?= $oid ?>" class="mb-1 block px-2 text-[11px] font-bold">New image</label>
                                <input id="outfit-img-<?= $oid ?>" name="outfit_img[<?= $oid ?>]" type="file" accept="image/jpeg,image/png,image/webp" class="<?= $fileClass ?> file:px-2">
                                <?= errorCampo($errores, 'outfit_img_' . $oid) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php for ($i = 0; $i < $maxNuevos; $i++):
                    $n = $nuevos[$i] ?? ['nom' => ''];
                    $errorEste = !empty($errores['new_nom_' . $i]) || !empty($errores['new_img_' . $i]); ?>
                    <!-- Hueco para un outfit nuevo: el JS lo enseña como formulario o como tarjeta -->
                    <div class="w-full" data-nuevo data-usado="<?= ($n['nom'] !== '' || $errorEste) ? '1' : '0' ?>" role="group" aria-label="New outfit <?= $i + 1 ?>">
                        <!-- Formulario -->
                        <div data-formulario class="mx-auto w-fit space-y-3 rounded-2xl border border-dashed border-gray-500 p-4">
                            <p class="text-center text-xs font-bold">New outfit <?= $i + 1 ?></p>
                            <div class="<?= $filaClass ?>">
                                <label for="new-nom-<?= $i ?>" class="<?= $labelClass ?>">Outfit name:</label>
                                <div>
                                    <input id="new-nom-<?= $i ?>" name="new_nom[<?= $i ?>]" type="text" maxlength="100" value="<?= e($n['nom']) ?>" class="<?= $inputClass ?>" data-campo-nombre>
                                    <?= errorCampo($errores, 'new_nom_' . $i) ?>
                                </div>
                            </div>
                            <div class="<?= $filaClass ?>">
                                <label for="new-img-<?= $i ?>" class="<?= $labelClass ?>">Outfit IMG:</label>
                                <div>
                                    <input id="new-img-<?= $i ?>" name="new_img[<?= $i ?>]" type="file" accept="image/jpeg,image/png,image/webp" class="<?= $fileClass ?>" data-campo-imagen>
                                    <?= errorCampo($errores, 'new_img_' . $i) ?>
                                </div>
                            </div>
                        </div>
                        <!-- Tarjeta (solo con JS, cuando el hueco está rellenado) -->
                        <div data-tarjeta class="<?= $tarjetaClass ?>" hidden>
                            <img data-tarjeta-img alt="" class="h-24 w-full object-contain">
                            <p data-tarjeta-nombre class="w-full truncate text-xs font-bold"></p>
                            <div class="flex items-center gap-3 text-[11px] font-bold">
                                <button type="button" class="text-brand-pink hover:underline" data-reabrir>Edit<span class="sr-only"> new outfit <?= $i + 1 ?></span></button>
                                <button type="button" class="text-red-600 hover:underline" data-quitar>✕<span class="sr-only"> Remove new outfit <?= $i + 1 ?></span></button>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

            <?php if ($maxNuevos > 0): ?>
                <div class="mt-4 flex flex-col items-center gap-1" id="zona-anadir" hidden>
                    <button type="button" id="anadir-outfit" class="<?= $botonClass ?>" aria-describedby="anadir-ayuda">+ Add another outfit</button>
                    <p id="anadir-ayuda" class="text-[11px] text-gray-600" aria-live="polite"></p>
                </div>
            <?php else: ?>
                <p class="mt-4 text-center text-[11px] text-gray-600">This character already has the maximum of <?= OUTFITS_MAX ?> outfits. Remove one and save to add another.</p>
            <?php endif; ?>
        </section>

        <div class="columna-form columna-fija sangria mt-8 flex items-center gap-4">
            <button type="submit" class="rounded-full border border-black bg-brand-pink px-10 py-1.5 text-sm font-bold text-white hover:brightness-110"><?= $editando ? 'Save changes' : 'Create' ?></button>
            <a href="index.php" class="text-xs font-bold text-brand-pink hover:underline">Cancel</a>
        </div>
    </form>
</main>

<style>
    /* El atributo hidden tiene que ganar a las clases de Tailwind como "flex" (si no, se ve igualmente) */
    [hidden] { display: none !important; }
    /* Un outfit guardado con su panel de edición abierto se ensancha para que quepan los campos */
    [data-guardado]:has([data-panel]:not([hidden])) { width: 15rem; }

    /* Columna del formulario: título, campos, botones y Create empiezan en el mismo borde izquierdo.
       Mide lo mismo que el bloque obligatorio: 7rem de etiqueta + 0.75rem de hueco + 17rem de campo. */
    .columna-form { width: 100%; max-width: 24rem; margin-inline: auto; }
    @media (min-width: 640px) {
        .columna-form { max-width: none; width: 24.75rem; }
        .sangria { padding-left: 7.75rem; }   /* empieza donde empiezan las cajas de texto */
    }
    /* En pantalla grande, con "Additional info" abierto la columna cabe los dos bloques (24.75 + 3 + 24.75).
       Sin JS no hay data-info y se queda abierta. El JS pone data-animar al pulsar el botón para que
       el cambio de ancho sea una transición; al cargar la página no se anima.
       .columna-fija (título, botón de outfits y Create) no se ensancha: se queda quieta en su sitio. */
    @media (min-width: 1024px) {
        main:not([data-info="cerrada"]) .columna-form:not(.columna-fija) { width: 52.5rem; }
        main[data-animar] .columna-form:not(.columna-fija) { transition: width 0.35s ease; }
    }
    /* Al abrir un bloque aparece con un pequeño desplazamiento. Respeta "reducir movimiento" del sistema */
    @keyframes aparecer { from { opacity: 0; transform: translateY(-0.5rem); } }
    .anim-aparecer:not([hidden]) { animation: aparecer 0.25s ease-out; }
    @media (prefers-reduced-motion: reduce) {
        .anim-aparecer:not([hidden]) { animation: none; }
        main[data-animar] .columna-form { transition: none; }
    }
</style>
<script src="assets/js/input_fichero.js"></script>
<script src="assets/js/personaje_form.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
