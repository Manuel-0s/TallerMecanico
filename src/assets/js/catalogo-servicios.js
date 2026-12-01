document.addEventListener('DOMContentLoaded', async () => {
    const catalogo = document.getElementById('catalogo-servicios');
    if (!catalogo) return;

    const mostrarMensaje = (mensaje, clase) => {
        const estado = document.createElement('div');
        estado.className = `alert ${clase} text-center`;
        estado.setAttribute('role', clase === 'alert-danger' ? 'alert' : 'status');
        estado.textContent = mensaje;
        catalogo.replaceChildren(estado);
    };

    const crearTarjeta = (servicio) => {
        if (
            !servicio ||
            typeof servicio.servicio !== 'string' ||
            !Number.isFinite(Number(servicio.precio_base))
        ) {
            throw new Error('El endpoint devolvió un servicio con formato inválido.');
        }

        const columna = document.createElement('div');
        columna.className = 'col-12 col-md-6 col-lg-4';

        const tarjeta = document.createElement('article');
        tarjeta.className = 'card service-card h-100 border-0 shadow-sm overflow-hidden';
        columna.append(tarjeta);

        const imagenContenedor = document.createElement('div');
        imagenContenedor.className = 'service-card-img';
        tarjeta.append(imagenContenedor);

        if (typeof servicio.imagen === 'string' && servicio.imagen.trim() !== '') {
            const imagen = document.createElement('img');
            imagen.src = `/assets/images/uploads/${encodeURIComponent(servicio.imagen.trim())}`;
            imagen.alt = servicio.servicio;
            imagen.loading = 'lazy';
            imagenContenedor.append(imagen);
        } else {
            const marcador = document.createElement('div');
            marcador.className = 'd-flex align-items-center justify-content-center text-primary py-5';
            marcador.setAttribute('aria-hidden', 'true');
            const icono = document.createElement('i');
            icono.className = 'fa-solid fa-car-wrench fa-3x';
            marcador.append(icono);
            imagenContenedor.append(marcador);
        }

        const precio = document.createElement('span');
        precio.className = 'badge text-bg-primary rounded-pill fs-6 service-card-price';
        precio.textContent = new Intl.NumberFormat('es-MX', {
            style: 'currency',
            currency: 'MXN'
        }).format(Number(servicio.precio_base));
        imagenContenedor.append(precio);

        const cuerpo = document.createElement('div');
        cuerpo.className = 'card-body p-4 d-flex flex-column';
        tarjeta.append(cuerpo);

        const titulo = document.createElement('h3');
        titulo.className = 'h5 fw-bold';
        titulo.textContent = servicio.servicio;
        cuerpo.append(titulo);

        const descripcion = document.createElement('p');
        descripcion.className = 'card-text text-secondary small flex-grow-1';
        descripcion.textContent = typeof servicio.descripcion === 'string' ? servicio.descripcion : '';
        cuerpo.append(descripcion);

        return columna;
    };

    try {
        const respuesta = await fetch(catalogo.dataset.endpoint, {
            headers: { Accept: 'application/json' }
        });
        if (!respuesta.ok) {
            throw new Error(`El endpoint respondió con HTTP ${respuesta.status}.`);
        }

        const servicios = await respuesta.json();
        if (!Array.isArray(servicios)) {
            throw new Error('El endpoint no devolvió una lista de servicios.');
        }

        if (servicios.length === 0) {
            mostrarMensaje('Pronto publicaremos nuestro catálogo de servicios.', 'alert-info');
            return;
        }

        const fila = document.createElement('div');
        fila.className = 'row g-4';
        servicios.forEach((servicio) => fila.append(crearTarjeta(servicio)));
        catalogo.replaceChildren(fila);
    } catch (error) {
        console.error('No fue posible cargar el catálogo de servicios.', error);
        mostrarMensaje('No fue posible cargar los servicios. Intenta de nuevo más tarde.', 'alert-danger');
    }
});
