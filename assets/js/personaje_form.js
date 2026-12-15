/**
 * Autor: Raul Rubio - Pt05
 * personaje_form.js
 * Comportamiento del formulario de crear/editar personaje:
 *  - "Additional info" y "Additional outfits": botones que abren y cierran sus bloques.
 *  - Outfits nuevos de uno en uno: "Add another outfit" solo se activa cuando el actual
 *    tiene nombre e imagen; entonces se encoge en una tarjeta con miniatura.
 *  - Vista previa de la imagen principal.
 * Es una mejora progresiva: sin este script todo se ve abierto y el formulario funciona igual.
 * Cerrar un bloque solo lo esconde: los campos se siguen enviando con lo que tengan escrito.
 */
(function () {
    'use strict';

    /* ---------- Abrir y cerrar bloques ---------- */

    /** Conecta un botón con su bloque (aria-expanded + atributo hidden). */
    function prepararDesplegable(boton, bloque, alAbrir) {
        if (!boton || !bloque) {
            return;
        }
        var signo = boton.querySelector('[data-signo]');

        function poner(abierto) {
            bloque.hidden = !abierto;
            boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            if (signo) {
                signo.textContent = abierto ? '−' : '+';
            }
            if (abierto && alAbrir) {
                alAbrir();
            }
        }

        boton.hidden = false;
        poner(bloque.dataset.abierto === '1');
        boton.addEventListener('click', function () {
            poner(bloque.hidden);
        });
    }

    /* ---------- Selectores de fichero ---------- */

    /**
     * El <input type="file"> nativo pinta su propio texto ("Seleccionar archivo / Ningún archivo
     * seleccionado"), en el idioma del navegador y sin poder recortarlo. Se esconde visualmente
     * (sr-only: sigue siendo accesible con teclado y lector de pantalla) y se pinta al lado
     * un botón "Choose file" y el nombre del fichero elegido.
     */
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

    document.querySelectorAll('#form-personaje input[type="file"]').forEach(mejorarInputFichero);

    /* ---------- Imagen principal: vista previa ---------- */

    var inputImagen = document.getElementById('imatge');
    var previa = document.getElementById('imatge-preview');
    var srcOriginal = previa ? previa.getAttribute('src') : null;

    /** Muestra en un <img> el fichero elegido (URL temporal del navegador, no se sube nada). */
    function mostrarFichero(input, img, srcSiVacio) {
        if (img.dataset.urlTemporal) {
            URL.revokeObjectURL(img.dataset.urlTemporal);   // libera la anterior
            delete img.dataset.urlTemporal;
        }
        var fichero = input.files && input.files[0];
        if (fichero) {
            img.dataset.urlTemporal = URL.createObjectURL(fichero);
            img.src = img.dataset.urlTemporal;
            img.hidden = false;
        } else if (srcSiVacio) {
            img.src = srcSiVacio;
            img.hidden = false;
        } else {
            img.removeAttribute('src');
            img.hidden = true;
        }
    }

    if (inputImagen && previa) {
        inputImagen.addEventListener('change', function () {
            mostrarFichero(inputImagen, previa, srcOriginal);
        });
    }

    /* ---------- Outfits guardados: botón Edit ---------- */

    document.querySelectorAll('[data-guardado]').forEach(function (tarjeta) {
        var boton = tarjeta.querySelector('[data-editar]');
        var panel = tarjeta.querySelector('[data-panel]');
        prepararDesplegable(boton, panel, function () {
            panel.querySelector('input').focus();
        });
    });

    /* ---------- Outfits nuevos, de uno en uno ---------- */

    var lista = document.getElementById('lista-outfits');
    var huecos = Array.prototype.slice.call(document.querySelectorAll('[data-nuevo]'));
    var zonaAnadir = document.getElementById('zona-anadir');
    var botonAnadir = document.getElementById('anadir-outfit');
    var ayudaAnadir = document.getElementById('anadir-ayuda');

    function campoNombre(hueco) { return hueco.querySelector('[data-campo-nombre]'); }
    function campoImagen(hueco) { return hueco.querySelector('[data-campo-imagen]'); }

    /** Un hueco está completo cuando tiene nombre e imagen. */
    function completo(hueco) {
        var img = campoImagen(hueco);
        return campoNombre(hueco).value.trim() !== '' && img.files && img.files.length > 0;
    }

    /**
     * Cambia el estado de un hueco:
     *  - 'oculto':    no se ve (sin usar).
     *  - 'formulario': se está rellenando; ocupa toda la fila, al final de la lista.
     *  - 'tarjeta':   rellenado; se ve pequeño con su miniatura y su nombre.
     */
    function ponerEstado(hueco, estado) {
        hueco.dataset.estado = estado;
        hueco.hidden = estado === 'oculto';
        hueco.querySelector('[data-formulario]').hidden = estado !== 'formulario';
        hueco.querySelector('[data-tarjeta]').hidden = estado !== 'tarjeta';
        // En formulario ocupa toda la fila y va al final; en tarjeta es una más en la fila
        hueco.classList.toggle('w-full', estado === 'formulario');
        hueco.classList.toggle('order-last', estado === 'formulario');

        if (estado === 'tarjeta') {
            hueco.querySelector('[data-tarjeta-nombre]').textContent = campoNombre(hueco).value.trim();
            mostrarFichero(campoImagen(hueco), hueco.querySelector('[data-tarjeta-img]'), null);
        }
    }

    function huecosEn(estado) {
        return huecos.filter(function (h) { return h.dataset.estado === estado; });
    }

    /** Activa o desactiva "Add another outfit" y explica por qué. */
    function actualizarBoton() {
        if (!botonAnadir) {
            return;
        }
        var abiertos = huecosEn('formulario');
        var libres = huecosEn('oculto');
        var usados = huecos.length - libres.length;
        var todosCompletos = abiertos.every(completo);

        botonAnadir.disabled = libres.length === 0 || !todosCompletos;

        if (libres.length === 0) {
            ayudaAnadir.textContent = 'You can add up to ' + huecos.length + ' new outfits each time you save.';
        } else if (!todosCompletos) {
            ayudaAnadir.textContent = 'Fill in the name and image to add another outfit (' + usados + ' of ' + huecos.length + ').';
        } else {
            ayudaAnadir.textContent = usados + ' of ' + huecos.length + ' new outfits.';
        }
    }

    if (huecos.length > 0) {
        // Estado inicial: los huecos que ya traen datos (p. ej. tras un error) se abren; el resto, ocultos.
        // Ojo: tras un error del servidor el navegador NO conserva los ficheros elegidos, hay que volver a elegirlos.
        huecos.forEach(function (h) {
            ponerEstado(h, h.dataset.usado === '1' ? 'formulario' : 'oculto');
        });
        if (huecosEn('formulario').length === 0) {
            ponerEstado(huecos[0], 'formulario');
        }
        zonaAnadir.hidden = false;
        actualizarBoton();

        // Cualquier cambio en un campo puede activar el botón
        lista.addEventListener('input', actualizarBoton);
        lista.addEventListener('change', actualizarBoton);

        botonAnadir.addEventListener('click', function () {
            // Los abiertos (todos completos) se encogen en tarjeta y se abre el siguiente hueco libre
            huecosEn('formulario').forEach(function (h) { ponerEstado(h, 'tarjeta'); });
            var siguiente = huecosEn('oculto')[0];
            if (siguiente) {
                ponerEstado(siguiente, 'formulario');
                campoNombre(siguiente).focus();
            }
            actualizarBoton();
        });

        huecos.forEach(function (hueco) {
            // Edit: la tarjeta vuelve a ser formulario
            hueco.querySelector('[data-reabrir]').addEventListener('click', function () {
                ponerEstado(hueco, 'formulario');
                campoNombre(hueco).focus();
                actualizarBoton();
            });

            // ✕: se vacía el hueco (ya no se enviará) y se pasa al final para reutilizarlo
            hueco.querySelector('[data-quitar]').addEventListener('click', function () {
                campoNombre(hueco).value = '';
                campoImagen(hueco).value = '';
                campoImagen(hueco).dispatchEvent(new Event('change', { bubbles: true }));   // vuelve a "No file chosen"
                mostrarFichero(campoImagen(hueco), hueco.querySelector('[data-tarjeta-img]'), null);
                ponerEstado(hueco, 'oculto');
                lista.appendChild(hueco);
                huecos.splice(huecos.indexOf(hueco), 1);
                huecos.push(hueco);
                // Si no queda ningún formulario abierto, se abre uno vacío
                if (huecosEn('formulario').length === 0) {
                    ponerEstado(huecosEn('oculto')[0], 'formulario');
                }
                actualizarBoton();
                botonAnadir.focus();
            });
        });
    }

    /* ---------- Bloques principales (al final, cuando ya está todo preparado) ---------- */

    var main = document.getElementById('main');
    var botonInfo = document.getElementById('toggle-info');
    var bloqueInfo = document.getElementById('bloque-info');
    prepararDesplegable(botonInfo, bloqueInfo);

    // El CSS usa data-info para ensanchar o estrechar la columna del formulario.
    // data-animar solo se pone al pulsar, así el cambio se anima pero la carga de la página no.
    function marcarInfo() {
        main.dataset.info = bloqueInfo.hidden ? 'cerrada' : 'abierta';
    }
    if (main && botonInfo && bloqueInfo) {
        marcarInfo();
        botonInfo.addEventListener('click', function () {
            main.dataset.animar = '1';
            marcarInfo();
        });
    }
    prepararDesplegable(document.getElementById('toggle-outfits'), document.getElementById('bloque-outfits'));
})();
