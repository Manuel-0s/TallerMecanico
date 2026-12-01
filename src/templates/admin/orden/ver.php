<?php
$datos = $datos ?? [];
$conceptos = is_array($datos['conceptos'] ?? null) ? $datos['conceptos'] : [];
$e = static fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$ordenCerrada = in_array($datos['estatus'] ?? '', ['terminada', 'entregada'], true);
$fecha = static function ($valor): string {
    if (!$valor) {
        return '—';
    }
    $timestamp = strtotime($valor);
    return $timestamp === false ? '—' : date('d/m/Y H:i', $timestamp);
};
$total = 0.0;
foreach ($conceptos as $concepto) {
    $total += (float) $concepto['cantidad'] * (float) $concepto['costo_unitario'];
}
?>

<div id="orden-detalle" class="my-5 mx-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Orden <?= $e($datos['folio'] ?? '') ?></h2>
            <p class="text-muted mb-0">Consulta la orden y los conceptos registrados.</p>
        </div>
        <div class="d-flex gap-2 orden-no-print">
            <a href="orden.php" class="btn btn-outline-secondary">Volver</a>
            <?php if (!$ordenCerrada): ?>
                <a href="orden.php?accion=terminar&amp;id=<?= (int) $datos['id_orden'] ?>"
                    class="btn btn-success js-confirmar"
                    data-titulo="¿Terminar esta reparación?"
                    data-mensaje="La orden se marcará como terminada y se registrará la fecha de cierre."
                    data-icono="warning"
                    data-confirmar="Sí, terminar">
                    <i class="fa-solid fa-check me-1"></i> Terminar reparación
                </a>
            <?php endif; ?>
            <?php if (!$ordenCerrada): ?>
                <a href="orden.php?accion=update&id=<?= (int) $datos['id_orden'] ?>" class="btn btn-primary">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Editar
                </a>
            <?php endif; ?>
        </div>
    </div>

    <section class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="small text-secondary">Vehículo</div>
                    <div class="fw-semibold" data-pdf-field="vehiculo"><?= $e($datos['vehiculo_texto'] ?? '—') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="small text-secondary">Cliente</div>
                    <div class="fw-semibold" data-pdf-field="cliente"><?= $e($datos['cliente_texto'] ?? '—') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="small text-secondary">Estatus</div>
                    <div class="fw-semibold" data-pdf-field="estatus"><?= $e(ucfirst(str_replace('_', ' ', $datos['estatus'] ?? ''))) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="small text-secondary">Fecha de ingreso</div>
                    <div data-pdf-field="fecha-ingreso"><?= $e($fecha($datos['fecha_ingreso'] ?? null)) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="small text-secondary">Fecha de cierre</div>
                    <div data-pdf-field="fecha-cierre"><?= $e($fecha($datos['fecha_cierre'] ?? null)) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="small text-secondary">Kilometraje</div>
                    <div data-pdf-field="kilometraje"><?= $e($datos['kilometraje'] ?? '—') ?></div>
                </div>
            </div>
        </div>
    </section>

    <section class="card shadow-sm border-0">
        <div class="table-responsive p-3">
            <table id="orden-conceptos" class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Concepto</th>
                        <th>Tipo</th>
                        <th class="text-end">Cantidad</th>
                        <th class="text-end">Precio unitario</th>
                        <th class="text-end">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($conceptos as $concepto): ?>
                        <?php $importe = (float) $concepto['cantidad'] * (float) $concepto['costo_unitario']; ?>
                        <tr>
                            <td><?= $e($concepto['concepto']) ?></td>
                            <td><?= $e(ucfirst(str_replace('_', ' ', $concepto['tipo']))) ?></td>
                            <td class="text-end"><?= $e($concepto['cantidad']) ?></td>
                            <td class="text-end"><?= $e(number_format((float) $concepto['costo_unitario'], 2)) ?></td>
                            <td class="text-end"><?= $e(number_format($importe, 2)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$conceptos): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">La orden no tiene conceptos.</td></tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Total</th>
                        <th id="orden-total" class="text-end"><?= $e(number_format($total, 2)) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php if (($_GET['pdf'] ?? '') === '1'): ?>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
            <script src="/assets/js/orden-pdf.js"></script>
        <?php endif; ?>
    </section>
</div>
