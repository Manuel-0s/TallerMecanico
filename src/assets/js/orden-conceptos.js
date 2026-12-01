document.addEventListener('DOMContentLoaded', () => {
    const contenedor = document.getElementById('conceptos');
    const plantilla  = document.getElementById('tpl-concepto');
    const btnAgregar = document.getElementById('btn-agregar-concepto');
    const totalEl    = document.getElementById('orden-total');
    if (!contenedor || !plantilla || !btnAgregar) return;

    const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });
    let indice = 0;

    const filas = () => contenedor.querySelectorAll('.js-fila');
    const campo = (fila, nombre) => fila.querySelector(`[data-campo="${nombre}"]`);

    // Recalcula el total y evita quitar la última fila
    function actualizar() {
        const todas = filas();
        let total = 0;

        todas.forEach((fila) => {
            fila.querySelector('.js-quitar').disabled = todas.length === 1;
            const esServicio = campo(fila, 'tipo').value === 'servicio';
            const selectorServicio = campo(fila, 'id_servicio');
            fila.querySelector('.js-servicio-container').classList.toggle('d-none', !esServicio);
            selectorServicio.disabled = !esServicio;
            selectorServicio.required = esServicio;
            if (!esServicio) selectorServicio.value = '';

            const cantidad = parseFloat(campo(fila, 'cantidad').value) || 0;
            const costo    = parseFloat(campo(fila, 'costo_unitario').value) || 0;
            total += cantidad * costo;
        });

        totalEl.textContent = dinero.format(total);
    }

    // Clona la plantilla; "valores" rellena la fila (al editar o tras un error)
    function agregarFila(valores = {}) {
        contenedor.insertAdjacentHTML('beforeend', plantilla.innerHTML.replaceAll('__i__', indice++));
        const fila = contenedor.lastElementChild;

        Object.entries(valores).forEach(([nombre, valor]) => {
            const input = campo(fila, nombre);
            if (input && valor !== null && valor !== undefined) input.value = valor;
        });

        actualizar();
        return fila;
    }

    btnAgregar.addEventListener('click', () => {
        campo(agregarFila(), 'concepto').focus();
    });

    contenedor.addEventListener('click', (e) => {
        const boton = e.target.closest('.js-quitar');
        if (!boton || boton.disabled) return;
        boton.closest('.js-fila').remove();
        actualizar();
    });

    contenedor.addEventListener('input', actualizar);
    contenedor.addEventListener('change', actualizar);

    // Filas iniciales: las guardadas (editar / error de validación) o una vacía
    let iniciales = [];
    try {
        iniciales = JSON.parse(contenedor.dataset.conceptos || '[]');
    } catch (e) {
        iniciales = [];
    }

    if (iniciales.length) {
        iniciales.forEach((c) => agregarFila(c));
    } else {
        agregarFila();
    }
});