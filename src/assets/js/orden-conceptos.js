document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('conceptos');
    const plantilla = document.getElementById('tpl-concepto');
    const btnAgregar = document.getElementById('btn-agregar-concepto');
    const totalEl = document.getElementById('orden-total');
    if (!contenedor || !plantilla || !btnAgregar || !totalEl) return;

    const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    let indice = 0;

    const filas = () => contenedor.querySelectorAll('.js-fila');
    const campo = (fila, nombre) => fila.querySelector(`[data-campo="${nombre}"]`);

    function actualizarFila(fila, totalFilas) {
        const botonQuitar = fila.querySelector('.js-quitar');
        const servicio = campo(fila, 'id_servicio');
        const opcion = servicio.selectedOptions[0];
        const costo = campo(fila, 'costo_unitario');
        const referencia = fila.querySelector('.js-precio-referencia');
        const precioBase = fila.querySelector('.js-precio-base');
        const modificado = fila.querySelector('.js-precio-modificado');
        const valorBase = opcion?.dataset.precio;
        const cantidad = parseFloat(campo(fila, 'cantidad').value) || 0;
        const actual = Number(costo.value);
        const subtotal = cantidad * (Number.isFinite(actual) ? actual : 0);

        botonQuitar.disabled = totalFilas === 1;
        if (!servicio.value || valorBase === undefined || valorBase === '') {
            referencia.classList.add('d-none');
            modificado.classList.add('d-none');
            return subtotal;
        }

        const base = Number(valorBase);
        precioBase.textContent = dinero.format(base);
        referencia.classList.remove('d-none');
        modificado.classList.toggle(
            'd-none',
            costo.value !== '' &&
            Number.isFinite(actual) &&
            Math.round(actual * 100) === Math.round(base * 100)
        );
        return subtotal;
    }

    function actualizar() {
        const todas = filas();
        let total = 0;
        todas.forEach((fila) => {
            total += actualizarFila(fila, todas.length);
        });
        totalEl.textContent = dinero.format(total);
    }

    function agregarFila(valores = {}) {
        contenedor.insertAdjacentHTML('beforeend', plantilla.innerHTML.replaceAll('__i__', indice++));
        const fila = contenedor.lastElementChild;
        const tipo = campo(fila, 'tipo');
        const datosFila = valores && typeof valores === 'object' ? valores : {};

        Object.entries(datosFila).forEach(([nombre, valor]) => {
            const input = campo(fila, nombre);
            if (!input || valor === null || valor === undefined) return;
            if (
                input instanceof HTMLSelectElement &&
                !Array.from(input.options).some((opcion) => opcion.value === String(valor))
            ) {
                input.add(new Option(`Valor previo no disponible (${valor})`, String(valor), true, true));
            }
            input.value = valor;
        });
        if (!Object.prototype.hasOwnProperty.call(datosFila, 'tipo')) {
            const tipoSinServicio = Array.from(tipo.options).find((opcion) => opcion.value !== 'servicio');
            if (tipoSinServicio) tipo.value = tipoSinServicio.value;
        }

        actualizar();
        return fila;
    }

    btnAgregar.addEventListener('click', () => {
        campo(agregarFila(), 'concepto').focus();
    });

    contenedor.addEventListener('change', (evento) => {
        const selector = evento.target.closest('.js-servicio-relacionado');
        if (!selector) {
            actualizar();
            return;
        }

        const opcion = selector.selectedOptions[0];
        const fila = selector.closest('.js-fila');
        const nombre = campo(fila, 'concepto');
        const tipo = campo(fila, 'tipo');
        const costo = campo(fila, 'costo_unitario');

        if (selector.value) {
            if (!nombre.value.trim()) nombre.value = opcion.dataset.nombre || '';
            tipo.value = 'servicio';
            costo.value = opcion.dataset.precio || '';
        } else if (tipo.value === 'servicio') {
            const tipoSinServicio = Array.from(tipo.options).find((opcionTipo) => opcionTipo.value !== 'servicio');
            if (tipoSinServicio) tipo.value = tipoSinServicio.value;
        }
        actualizar();
    });

    contenedor.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('.js-quitar');
        if (!boton || boton.disabled) return;

        const fila = boton.closest('.js-fila');
        if (campo(fila, 'id_servicio').value) {
            const resultado = await Swal.fire({
                title: '¿Quitar este concepto de la orden?',
                text: 'El servicio solicitado en la cita no se modificará.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, quitar',
                cancelButtonText: 'Conservar',
                confirmButtonColor: '#dc3545',
                reverseButtons: true
            });
            if (!resultado.isConfirmed) return;
        }

        fila.remove();
        actualizar();
    });

    contenedor.addEventListener('input', actualizar);

    let iniciales = [];
    try {
        iniciales = JSON.parse(contenedor.dataset.conceptos || '[]');
    } catch (error) {
        iniciales = [];
    }

    if (iniciales.length) {
        iniciales.forEach((concepto) => agregarFila(concepto));
    } else {
        agregarFila();
    }
});
