<?php
require_once __DIR__ . '/../admin/models/orden/orden.class.php';
require_once __DIR__ . '/../admin/models/vehiculo/vehiculo.class.php';
require_once __DIR__ . '/../admin/models/servicio/servicios.class.php';
require_once __DIR__ . '/../admin/services/orden.service.php';

$titulo = 'Consultar orden';
$paginaActual = 'orden';
$ordenService = new OrdenService(new Orden(), new Vehiculo(), new Servicio());
$folioBusqueda = '';
$orden = null;
$alerta = null;

$e = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
$fecha = static function ($valor): string {
    if (!$valor) {
        return '—';
    }

    $timestamp = strtotime((string) $valor);
    return $timestamp === false ? '—' : date('d/m/Y H:i', $timestamp);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $folioRecibido = $_POST['folio'] ?? null;
    $folioBusqueda = is_string($folioRecibido) ? $folioRecibido : '';
    try {
        $orden = $ordenService->consultarPorFolio($folioRecibido);
        if (!$orden) {
            $alerta = 'No encontramos una orden con ese folio.';
        }
    } catch (ValidacionException $exception) {
        $alerta = $exception->getMessage();
    }
}

$conceptos = is_array($orden['conceptos'] ?? null) ? $orden['conceptos'] : [];
$estatusActual = (string) ($orden['estatus'] ?? '');
$estatusPublico = in_array($estatusActual, ['terminada', 'entregada'], true)
    ? 'Cerrada'
    : 'Abierta';
$total = 0.0;
$totalServicios = 0.0;
$totalAdicionales = 0.0;
foreach ($conceptos as $concepto) {
    $importe = (float) $concepto['cantidad'] * (float) $concepto['costo_unitario'];
    $total += $importe;
    if ($concepto['tipo'] === 'servicio') {
        $totalServicios += $importe;
    } else {
        $totalAdicionales += $importe;
    }
}
$matricula = (string) ($orden['matricula'] ?? '');
$matriculaVisible = strlen($matricula) > 3
    ? str_repeat('*', strlen($matricula) - 3) . substr($matricula, -3)
    : $matricula;
$etiquetasTipo = [
    'servicio' => 'Servicio',
    'refaccion' => 'Refacción',
    'mano_obra' => 'Mano de obra',
];

include __DIR__ . '/../templates/public/header.php';
?>

<section class="section bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-xl-10">
                <div class="text-center mb-4">
                    <h1 class="display-6 fw-bold">Consulta el avance de tu orden</h1>
                    <p class="text-secondary mb-0">Ingresa el folio para ver el estado de la reparación y los cargos registrados.</p>
                </div>

                <form action="/pages/order-status.php" method="post" class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <label for="folio" class="form-label fw-semibold">Folio de la orden</label>
                        <div class="input-group">
                            <input id="folio" name="folio" type="text" class="form-control"
                                   value="<?= $e($folioBusqueda) ?>" maxlength="80" autocomplete="off" required>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Buscar
                            </button>
                        </div>
                    </div>
                </form>

                <?php if ($alerta !== null): ?>
                    <div class="alert alert-warning" role="alert"><?= $e($alerta) ?></div>
                <?php endif; ?>

                <?php if ($orden): ?>
                    <section class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4 p-md-5">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                                <div>
                                    <div class="small text-secondary">Folio</div>
                                    <h2 class="h3 fw-bold mb-0"><?= $e($orden['folio']) ?></h2>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-sm-6 col-lg-3">
                                    <div class="small text-secondary">Vehículo</div>
                                    <div class="fw-semibold">
                                        <?= $e(trim(($orden['marca'] ?? '') . ' ' . ($orden['modelo'] ?? '') . ' ' . ($orden['anio'] ?? ''))) ?>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="small text-secondary">Matrícula</div>
                                    <div class="fw-semibold"><?= $e($matriculaVisible) ?></div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="small text-secondary">Ingreso</div>
                                    <div><?= $e($fecha($orden['fecha_ingreso'] ?? null)) ?></div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="small text-secondary">Cierre</div>
                                    <div><?= $e($fecha($orden['fecha_cierre'] ?? null)) ?></div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                                <h3 class="h5 fw-bold mb-0">Avance de la reparación</h3>
                                <span class="badge rounded-pill <?= $estatusPublico === 'Cerrada' ? 'text-bg-success' : 'text-bg-primary' ?> fs-6">
                                    <?= $e($estatusPublico) ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <h3 class="h5 fw-bold mb-1">Conceptos y cargos</h3>
                                <p class="small text-secondary mb-0">
                                    Aquí se muestran los servicios, refacciones, mano de obra y otros conceptos actualmente registrados.
                                </p>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-sm-4">
                                    <div class="border rounded-3 bg-light p-3 h-100">
                                        <div class="small text-secondary">Servicios</div>
                                        <div class="fw-semibold">$<?= $e(number_format($totalServicios, 2)) ?></div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="border rounded-3 bg-light p-3 h-100">
                                        <div class="small text-secondary">Cargos adicionales</div>
                                        <div class="fw-semibold">$<?= $e(number_format($totalAdicionales, 2)) ?></div>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="border rounded-3 bg-light p-3 h-100">
                                        <div class="small text-secondary">Total actual</div>
                                        <div class="fw-semibold">$<?= $e(number_format($total, 2)) ?></div>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table align-middle">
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
                                                <td>
                                                    <span class="badge <?= $concepto['tipo'] === 'servicio' ? 'text-bg-light border text-dark' : 'text-bg-warning' ?>">
                                                        <?= $e($etiquetasTipo[$concepto['tipo']] ?? ucfirst(str_replace('_', ' ', $concepto['tipo']))) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end"><?= $e($concepto['cantidad']) ?></td>
                                                <td class="text-end">$<?= $e(number_format((float) $concepto['costo_unitario'], 2)) ?></td>
                                                <td class="text-end">$<?= $e(number_format($importe, 2)) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (!$conceptos): ?>
                                            <tr><td colspan="5" class="text-center text-secondary py-4">Aún no hay cargos registrados.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="4" class="text-end">Total actual</th>
                                            <th class="text-end">$<?= $e(number_format($total, 2)) ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../templates/public/footer.php'; ?>
