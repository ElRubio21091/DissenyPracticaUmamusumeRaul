/**
 * Autor: Raul Rubio - Pt05
 * input_fichero.js
 * Selectores de fichero con el estilo de la web (formulario de personaje y perfil).
 * El <input type="file"> nativo pinta su propio texto ("Seleccionar archivo / Ningún archivo
 * seleccionado"), en el idioma del navegador y sin poder recortarlo. Se esconde visualmente
 * (sr-only: sigue siendo accesible con teclado y lector de pantalla) y se pinta al lado
 * un botón "Choose file" y el nombre del fichero elegido.
 * Mejora progresiva: sin este script se ve el selector normal del navegador y funciona igual.
 * Para vaciarlo desde otro script: input.value = '' y lanzar un evento 'change'.
 */
(function () {
    'use strict';

    function mejorarInputFichero(input) {
        var caja = document.createElement('div');
        caja.className = 'flex w-full items-center gap-2 rounded-full border border-black bg-white py-1 pl-1 pr-3 text-xs focus-within:ring-2 focus-within:ring-brand-pink';

        var boton = document.createElement('label');
        boton.htmlFor = input.id;
        boton.setAttribute('aria-hidden', 'true');   // el nombre accesible ya lo da su <label> de verdad
        boton.className = 'shrink-0 cursor-pointer rounded-full bg-brand-pink px-4 py-1 font-bold text-white hover:brightness-110';
        boton.textContent = 'Choose file';

        var nombre = document.createElement('span');
        nombre.className = 'min-w-0 truncate text-gray-600';

        function actualizar() {
            var fichero = input.files && input.files[0];
            nombre.textContent = fichero ? fichero.name : 'No file chosen';
            nombre.title = fichero ? fichero.name : '';   // nombre completo al pasar el ratón
        }

        input.parentNode.insertBefore(caja, input);
        caja.appendChild(boton);
        caja.appendChild(nombre);
        caja.appendChild(input);
        input.className = 'sr-only';
        input.addEventListener('change', actualizar);
        actualizar();
    }

    document.querySelectorAll('input[type="file"]').forEach(mejorarInputFichero);
})();
