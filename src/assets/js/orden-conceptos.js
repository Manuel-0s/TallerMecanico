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
            const precioBloqueado = fila.dataset.precioBloqueado === 'true';
            const tipo = campo(fila, 'tipo');
            const tipoOculto = campo(fila, 'tipo-hidden');
            const idServicio = campo(fila, 'id_servicio');
            if (tipo.value !== 'servicio' && !precioBloqueado) idServicio.value = '';
            const servicioRelacionado = idServicio.value !== '';

            const opcionServicio = Array.from(tipo.options).find((opcion) => opcion.value === 'servicio');
            if (opcionServicio) opcionServicio.disabled = !servicioRelacionado && !precioBloqueado;
            if (tipo.value === 'servicio' && !servicioRelacionado && !precioBloqueado) {
                tipo.value = 'otro';
            }

            tipo.disabled = precioBloqueado;
            tipoOculto.disabled = !precioBloqueado;
            tipoOculto.value = tipo.value;
            if (!servicioRelacionado && !precioBloqueado) idServicio.value = '';

            const costoUnitario = campo(fila, 'costo_unitario');
            costoUnitario.readOnly = precioBloqueado;
            costoUnitario.title = precioBloqueado ? 'Precio copiado de la cita' : '';
            fila.querySelector('.js-quitar').disabled = todas.length === 1 || precioBloqueado;

            const cantidad = parseFloat(campo(fila, 'cantidad').value) || 0;
            const costo    = parseFloat(costoUnitario.value) || 0;
            total += cantidad * costo;
        });

        totalEl.textContent = dinero.format(total);
    }

    // Clona la plantilla; "valores" rellena la fila (al editar o tras un error)
    function agregarFila(valores = {}) {
        contenedor.insertAdjacentHTML('beforeend', plantilla.innerHTML.replaceAll('__i__', indice++));
        const fila = contenedor.lastElementChild;
        fila.dataset.precioBloqueado = valores.precio_bloqueado === true ? 'true' : 'false';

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