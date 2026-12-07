/**
 * Comportamiento de la interfaz del Sistema de Inventario Administrativo.
 *
 * Solo mejora la/usabilidad sobre el HTML ya renderizado por el servidor:
 * no valida permisos ni reemplaza ninguna comprobación del servidor.
 */
(function () {
    'use strict';

    /* ------------------------------------------------------------------ */
    /* Utilidades                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * Normaliza el texto de búsqueda: minúsculas y sin acentos, para que
     * "tecnologia" encuentre "Tecnología".
     */
    function normalizar(texto) {
        return String(texto || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    /**
     * Devuelve los elementos <tr> de datos de una tabla, excluyendo el
     * encabezado y las filas auxiliares de estado vacío.
     *
     * Se comprueba el atributo con hasAttribute y no con dataset: un atributo
     * sin valor llega como cadena vacía, que en un if sería falsa.
     */
    function filasDe(tabla) {
        return Array.prototype.filter.call(
            tabla.tBodies.length ? tabla.tBodies[0].rows : [],
            function (fila) {
                return !fila.hasAttribute('data-fila-vacia');
            }
        );
    }

    /* ------------------------------------------------------------------ */
    /* Menú lateral en pantallas pequeñas                                  */
    /* ------------------------------------------------------------------ */

    function iniciarMenu() {
        var botones = document.querySelectorAll('[data-alternar-menu]');

        Array.prototype.forEach.call(botones, function (boton) {
            var menu = document.querySelector(boton.dataset.alternarMenu);

            if (!menu) {
                return;
            }

            boton.addEventListener('click', function () {
                var abierto = menu.classList.toggle('menu-lateral--abierto');
                boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            });
        });

        // Al volver al ancho de escritorio el menú no debe quedar abierto a medias.
        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) {
                var abiertos = document.querySelectorAll('.menu-lateral--abierto');

                Array.prototype.forEach.call(abiertos, function (menu) {
                    menu.classList.remove('menu-lateral--abierto');
                });

                Array.prototype.forEach.call(botones, function (boton) {
                    boton.setAttribute('aria-expanded', 'false');
                });
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Mostrar u ocultar la contraseña en el ingreso                       */
    /* ------------------------------------------------------------------ */

    function iniciarVerContrasena() {
        var interruptores = document.querySelectorAll('[data-ver-contrasena]');

        Array.prototype.forEach.call(interruptores, function (interruptor) {
            var campo = document.getElementById(interruptor.dataset.verContrasena);

            if (!campo) {
                return;
            }

            interruptor.addEventListener('click', function () {
                var visible = campo.type === 'text';
                var iconoAbierto = interruptor.querySelector('.icono-ojo:not(.icono-ojo--oculto)');
                var iconoCerrado = interruptor.querySelector('.icono-ojo--oculto');
                campo.type = visible ? 'password' : 'text';
                interruptor.setAttribute('aria-pressed', visible ? 'false' : 'true');
                interruptor.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');

                if (iconoAbierto && iconoCerrado) {
                    iconoAbierto.hidden = !visible;
                    iconoCerrado.hidden = visible;
                }
            });
        });
    }

    function iniciarValidacionIngreso() {
        var formulario = document.querySelector('[data-login-form]');

        if (!formulario) {
            return;
        }

        var credencial = formulario.elements.credencial;
        var cedulaValida = /^(?:V-)?[0-9]{1,18}$/i;
        var correoValido = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        function validarCredencial() {
            var valor = credencial.value.trim();
            var valido = valor === '' || cedulaValida.test(valor)
                || (valor.length <= 150 && correoValido.test(valor));

            credencial.setCustomValidity(
                valido ? '' : 'Ingrese una cédula válida o un correo electrónico válido.'
            );
        }

        credencial.addEventListener('input', validarCredencial);
        validarCredencial();
    }

    /* ------------------------------------------------------------------ */
    /* Evitar el doble envío del formulario de ingreso                     */
    /* ------------------------------------------------------------------ */

    function iniciarEnvioUnico() {
        var formularios = document.querySelectorAll('[data-envio-una-vez]');

        Array.prototype.forEach.call(formularios, function (formulario) {
            if (formulario.hasAttribute('data-demo-form')) {
                return;
            }

            formulario.addEventListener('submit', function () {
                var boton = formulario.querySelector('button[type="submit"]');

                if (!boton || boton.disabled) {
                    return;
                }

                boton.disabled = true;
                boton.dataset.textoOriginal = boton.textContent;
                boton.textContent = 'Verificando...';
            });
        });
    }

    function iniciarFormulariosDemo() {
        var formularios = document.querySelectorAll('[data-demo-form]');

        Array.prototype.forEach.call(formularios, function (formulario) {
            formulario.addEventListener('submit', function (evento) {
                evento.preventDefault();
                var mensaje = formulario.querySelector('[data-demo-feedback]');

                if (mensaje) {
                    mensaje.hidden = false;
                    mensaje.textContent = formulario.dataset.demoMessage || 'Prototipo visual: esta acción aún no guarda información.';
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /* Ocultar automáticamente las alertas transitorias                    */
    /* ------------------------------------------------------------------ */

    function iniciarAlertas() {
        var alertas = document.querySelectorAll('[data-alerta]');

        Array.prototype.forEach.call(alertas, function (alerta) {
            var segundos = parseInt(alerta.dataset.alerta, 10);

            if (!segundos || isNaN(segundos)) {
                return;
            }

            window.setTimeout(function () {
                alerta.classList.add('alerta--oculta');
            }, segundos * 1000);
        });
    }

    /* ------------------------------------------------------------------ */
    /* Buscador de tablas                                                 */
    /* ------------------------------------------------------------------ */

    function iniciarBuscadores() {
        var campos = document.querySelectorAll('[data-busca-en]');

        Array.prototype.forEach.call(campos, function (campo) {
            var tabla = document.querySelector(campo.dataset.buscaEn);

            if (!tabla) {
                return;
            }

            campo.addEventListener('input', function () {
                aplicarFiltrosTabla(tabla);
            });
        });
    }

    function aplicarFiltrosTabla(tabla) {
        var selector = '[data-busca-en="#' + tabla.id + '"]';
        var buscador = document.querySelector(selector);
        var filtroEstado = document.querySelector(
            '[data-filtrar-estado="#' + tabla.id + '"]'
        );
        var criterio = buscador ? normalizar(buscador.value) : '';
        var estadoSeleccionado = filtroEstado ? normalizar(filtroEstado.value) : '';
        var visibles = 0;

        filasDe(tabla).forEach(function (fila) {
            var coincideTexto = criterio === ''
                || normalizar(fila.textContent).indexOf(criterio) !== -1;
            var etiquetaEstado = fila.querySelector('.estado');
            var coincideEstado = estadoSeleccionado === ''
                || (etiquetaEstado && normalizar(etiquetaEstado.textContent) === estadoSeleccionado);
            fila.hidden = !coincideTexto || !coincideEstado;

            if (!fila.hidden) {
                visibles += 1;
            }
        });

        var mensajeVacio = tabla.querySelector('[data-fila-vacia]');
        if (mensajeVacio) {
            mensajeVacio.hidden = visibles !== 0;
        }
    }

    function iniciarFiltrosEstado() {
        var filtros = document.querySelectorAll('[data-filtrar-estado]');

        Array.prototype.forEach.call(filtros, function (filtro) {
            var tabla = document.querySelector(filtro.dataset.filtrarEstado);
            if (!tabla) {
                return;
            }

            filtro.addEventListener('change', function () {
                aplicarFiltrosTabla(tabla);
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /* Ordenar tablas por columna                                         */
    /* ------------------------------------------------------------------ */

    function ordenarTabla(tabla, columna, ascendente) {
        var cuerpo = tabla.tBodies[0];
        var filas = filasDe(tabla);

        filas.sort(function (a, b) {
            var valorA = a.cells[columna] ? a.cells[columna].textContent.trim() : '';
            var valorB = b.cells[columna] ? b.cells[columna].textContent.trim() : '';

            // Las columnas numéricas deben compararse como número, no como texto.
            var numeroA = parseFloat(valorA.replace(',', '.'));
            var numeroB = parseFloat(valorB.replace(',', '.'));

            if (!isNaN(numeroA) && !isNaN(numeroB)) {
                return ascendente ? numeroA - numeroB : numeroB - numeroA;
            }

            return ascendente
                ? valorA.localeCompare(valorB, 'es', { numeric: true, sensitivity: 'base' })
                : valorB.localeCompare(valorA, 'es', { numeric: true, sensitivity: 'base' });
        });

        filas.forEach(function (fila) {
            cuerpo.appendChild(fila);
        });
    }

    function iniciarOrdenamiento() {
        var cabeceras = document.querySelectorAll('th[data-ordenable]');

        Array.prototype.forEach.call(cabeceras, function (cabecera) {
            var tabla = cabecera.closest('table');
            var columna = Array.prototype.indexOf.call(cabecera.parentNode.cells, cabecera);

            if (!tabla || !tabla.tBodies.length || columna < 0) {
                return;
            }

            var ascendente = true;

            cabecera.classList.add('tabla__cabecera--ordenable');
            cabecera.setAttribute('tabindex', '0');
            cabecera.setAttribute('role', 'columnheader');

            var ordenar = function () {
                ordenarTabla(tabla, columna, ascendente);

                cabeceras.forEach(function (otra) {
                    otra.classList.remove('tabla__cabecera--ascendente', 'tabla__cabecera--descendente');
                });

                cabecera.classList.add(
                    ascendente ? 'tabla__cabecera--ascendente' : 'tabla__cabecera--descendente'
                );
                ascendente = !ascendente;
            };

            cabecera.addEventListener('click', ordenar);
            cabecera.addEventListener('keydown', function (evento) {
                if (evento.key === 'Enter' || evento.key === ' ') {
                    evento.preventDefault();
                    ordenar();
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /* Resaltar la barra que corresponde al elemento en foco o hover      */
    /* ------------------------------------------------------------------ */

    function iniciarResaltado() {
        var barras = document.querySelectorAll('.lista-barras__relleno');

        Array.prototype.forEach.call(barras, function (barra) {
            barra.setAttribute('title', (barra.dataset.valor || '') + ' (' + barra.style.width + ')');
        });
    }

    /* ------------------------------------------------------------------ */

    document.addEventListener('DOMContentLoaded', function () {
        iniciarMenu();
        iniciarVerContrasena();
        iniciarValidacionIngreso();
        iniciarEnvioUnico();
        iniciarFormulariosDemo();
        iniciarAlertas();
        iniciarBuscadores();
        iniciarFiltrosEstado();
        iniciarOrdenamiento();
        iniciarResaltado();
    });
})();
