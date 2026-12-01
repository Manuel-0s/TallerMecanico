document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('conceptos');
    const plantilla = document.getElementById('tpl-concepto');
    const btnAgregar = document.getElementById('btn-agregar-concepto');
    const selectorServicio = document.getElementById('servicio-catalogo');
    const totalEl = document.getElementById('orden-total');
    if (!contenedor || !plantilla || !btnAgregar || !selectorServicio || !totalEl) return;

    const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    let indice = 0;

    const filas = () => contenedor.querySelectorAll('.js-fila');
    const campo = (fila, nombre) => fila.querySelector(`[data-campo="${nombre}"]`);

    function actualizarFila(fila, totalFilas) {
        const botonQuitar = fila.querySelector('.js-quitar');
        const costo = campo(fila, 'costo_unitario');
        const cantidad = parseFloat(campo(fila, 'cantidad').value) || 0;
        const actual = Number(costo.value);
        const subtotal = cantidad * (Number.isFinite(actual) ? actual : 0);

        botonQuitar.disabled = totalFilas === 1;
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

    selectorServicio.addEventListener('change', () => {
        const opcion = selectorServicio.selectedOptions[0];
        if (!selectorServicio.value || !opcion) return;

        agregarFila({
            concepto: opcion.dataset.nombre || '',
            tipo: 'servicio',
            cantidad: '1',
            costo_unitario: opcion.dataset.precio || '',
            id_servicio: selectorServicio.value
        });
        if (selectorServicio.tomselect) {
            selectorServicio.tomselect.clear();
        } else {
            selectorServicio.value = '';
        }
    });

    contenedor.addEventListener('change', () => {
        actualizar();
    });

    contenedor.addEventListener('click', (evento) => {
        const boton = evento.target.closest('.js-quitar');
        if (!boton || boton.disabled) return;

        const fila = boton.closest('.js-fila');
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
