<?php
$titulo = 'Servicios';
$paginaActual = 'servicios';

include __DIR__ . '/../templates/public/header.php';
?>
<section class="section bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="display-6 fw-bold">Catálogo de servicios</h1>
            <p class="text-secondary mb-0">Explora los servicios disponibles en nuestro taller.</p>
        </div>

        <div id="catalogo-servicios" data-endpoint="/admin/api/servicio/index.php" aria-live="polite">
            <div class="text-center text-secondary py-5" role="status">
                <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                Cargando servicios...
            </div>
        </div>
    </div>
</section>

<script src="/assets/js/catalogo-servicios.js" defer></script>

<?php include __DIR__ . '/../templates/public/footer.php'; ?>
