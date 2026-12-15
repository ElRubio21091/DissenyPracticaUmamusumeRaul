/**
 * Autor: Raul Rubio - Pt05
 * perfil.js
 * Vista previa del avatar en "My profile":
 *  - Al elegir una imagen se ve al momento (URL temporal del navegador, no se sube nada hasta guardar).
 *  - Al marcar "Remove avatar" se ve la inicial; al desmarcarlo vuelve el avatar actual.
 * Mejora progresiva: sin este script el formulario funciona igual, solo sin vista previa.
 */
(function () {
    'use strict';

    var input   = document.getElementById('avatar');
    var previa  = document.getElementById('avatar-preview');
    var inicial = document.getElementById('avatar-inicial');
    var quitar  = document.getElementById('quitar-avatar');
    if (!input || !previa || !inicial) {
        return;
    }

    var srcOriginal = previa.getAttribute('src');   // null si el usuario no tiene avatar
    var urlTemporal = null;

    /** Enseña la imagen elegida; si no hay, la actual (salvo que se vaya a quitar); si no, la inicial. */
    function actualizar() {
        if (urlTemporal) {
            URL.revokeObjectURL(urlTemporal);   // libera la anterior
            urlTemporal = null;
        }
        var fichero = input.files && input.files[0];
        var src = null;
        if (fichero) {
            urlTemporal = URL.createObjectURL(fichero);
            src = urlTemporal;
        } else if (srcOriginal && !(quitar && quitar.checked)) {
            src = srcOriginal;
        }

        if (src) {
            previa.src = src;
        } else {
            previa.removeAttribute('src');
        }
        previa.hidden = !src;
        inicial.hidden = !!src;
    }

    input.addEventListener('change', actualizar);
    if (quitar) {
        quitar.addEventListener('change', actualizar);
    }
})();
