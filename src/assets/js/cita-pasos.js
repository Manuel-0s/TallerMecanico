document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formulario-cita');
    if (!form) return;

    const pasos = [...form.querySelectorAll('[data-paso]')];
    const nombresPasos = [
        'Datos del cliente',
        'Datos del vehículo',
        'Fecha y hora',
        'Servicios y observaciones'
    ];
    const textoPaso = document.getElementById('paso-texto');
    const tituloPaso = document.getElementById('paso-titulo');
    const barraProgreso = document.getElementById('paso-progreso');
    const contenedorProgreso = barraProgreso.closest('[role="progressbar"]');
    const errorServicios = document.getElementById('error-servicios');
    let pasoActual = Number(form.dataset.pasoInicial) || 0;

    const mostrarError = (titulo, mensaje, campo = null) => {
        if (typeof Swal === 'undefined') {
            if (campo) campo.reportValidity();
            return;
        }

        Swal.fire({
            icon: 'error',
            title: titulo,
            text: mensaje,
            confirmButtonText: 'Entendido'
        }).then(() => campo?.focus());
    };

    const mensajeCampo = (campo) => {
        const etiqueta = campo.labels?.[0]?.textContent.trim();
        return etiqueta ? `${etiqueta}: ${campo.validationMessage}` : campo.validationMessage;
    };

    const mostrarPaso = (indice) => {
        pasoActual = indice;
        pasos.forEach((paso, i) => {
            const activo = i === indice;
            paso.classList.toggle('d-none', !activo);
            paso.setAttribute('aria-hidden', String(!activo));
        });

        textoPaso.textContent = `Paso ${indice + 1} de ${pasos.length}`;
        tituloPaso.textContent = nombresPasos[indice];
        barraProgreso.style.width = `${((indice + 1) / pasos.length) * 100}%`;
        contenedorProgreso.setAttribute('aria-valuenow', String(indice + 1));
    };

    const buscarCampoInvalido = (indice) =>
        [...pasos[indice].querySelectorAll('input, select, textarea')]
            .find((campo) => !campo.checkValidity());

    const tieneServicios = () =>
        form.querySelector('input[name="data[id_servicio][]"]:checked') !== null;

    const validarPaso = (indice) => {
        const campoInvalido = buscarCampoInvalido(indice);
        if (campoInvalido) {
            mostrarError('Revisa los datos', mensajeCampo(campoInvalido), campoInvalido);
            return false;
        }

        if (indice === 3 && !tieneServicios()) {
            errorServicios.classList.remove('d-none');
            mostrarError(
                'Selecciona un servicio',
                'Debes elegir al menos un servicio para solicitar la cita.',
                form.querySelector('input[name="data[id_servicio][]"]')
            );
            return false;
        }

        if (indice === 3) errorServicios.classList.add('d-none');
        return true;
    };

    form.querySelectorAll('[data-siguiente]').forEach((boton) => {
        boton.addEventListener('click', () => {
            if (validarPaso(pasoActual)) mostrarPaso(Math.min(pasoActual + 1, pasos.length - 1));
        });
    });

    form.querySelectorAll('[data-anterior]').forEach((boton) => {
        boton.addEventListener('click', () => mostrarPaso(Math.max(pasoActual - 1, 0)));
    });

    form.addEventListener('submit', (evento) => {
        for (let indice = 0; indice < pasos.length; indice += 1) {
            const campoInvalido = buscarCampoInvalido(indice);
            if (campoInvalido || (indice === 3 && !tieneServicios())) {
                evento.preventDefault();
                mostrarPaso(indice);
                if (campoInvalido) {
                    mostrarError('Revisa los datos', mensajeCampo(campoInvalido), campoInvalido);
                } else {
                    errorServicios.classList.remove('d-none');
                    mostrarError(
                        'Selecciona un servicio',
                        'Debes elegir al menos un servicio para solicitar la cita.',
                        form.querySelector('input[name="data[id_servicio][]"]')
                    );
                }
                return;
            }
        }
    });

    form.querySelectorAll('input[name="data[id_servicio][]"]').forEach((servicio) => {
        servicio.addEventListener('change', () => {
            if (tieneServicios()) errorServicios.classList.add('d-none');
        });
    });

    mostrarPaso(pasoActual);

    const errorServidor = document.getElementById('error-cita');
    if (errorServidor && typeof Swal !== 'undefined') {
        const mensaje = errorServidor.textContent.trim();
        errorServidor.classList.add('d-none');
        mostrarError('No se pudo registrar la cita', mensaje);
    }
});
