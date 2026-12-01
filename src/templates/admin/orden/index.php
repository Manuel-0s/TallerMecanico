<?php $ordens = $ordens ?? []; ?>
<?php
$formatearFecha = static function ($fecha): string {
    if (empty($fecha)) {
        return '—';
    }

    $timestamp = strtotime($fecha);
    return $timestamp === false ? '—' : date('d/m/Y', $timestamp);
};
?>

<div class="my-5 mx-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                Órdenes de trabajo
                <span class="badge bg-primary-subtle text-primary rounded-pill fs-6 align-middle ms-2">
                    <?= count($ordens); ?>
                </span>
            </h2>
            <p class="text-muted mb-0">
                Consulta el estado, vehículo y fechas de las órdenes de trabajo registradas.
            </p>
        </div>
        <a href="orden.php?accion=create" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> Nueva orden
        </a>
    </div>

    <section class="card shadow-sm border-0">
        <div class="table-responsive mx-3 my-3">
            <table class="table table-hover mb-0 align-middle js-datatable">
                <thead>
                    <tr>
                        <th scope="col" class="ps-4 con-filtro">Folio</th>
                        <th scope="col" class="con-filtro">Cliente</th>
                        <th scope="col" class="con-filtro">Vehículo</th>
                        <th scope="col" class="con-fecha">Fecha de ingreso</th>
                        <th scope="col" class="con-fecha">Fecha de cierre</th>
                        <th scope="col">Kilometraje</th>
                        <th scope="col" class="con-filtro">Estatus</th>
                        <th scope="col" class="con-filtro">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ordens as $orden): ?>
                        <?php
                            $nombreCliente = trim(
                                ($orden['cliente_nombre'] ?? '') . ' ' .
                                ($orden['cliente_primer_apellido'] ?? '') . ' ' .
                                ($orden['cliente_segundo_apellido'] ?? '')
                            );
                            $vehiculo = trim(
                                ($orden['marca'] ?? '') . ' ' .
                                ($orden['modelo'] ?? '') . ' · ' .
                                ($orden['matricula'] ?? '')
                            );
                            $estatus = trim((string) ($orden['estatus'] ?? ''));
                            $fechaIngreso = $orden['fecha_ingreso'] ?? null;
                            $fechaCierre = $orden['fecha_cierre'] ?? null;
                            $ingresoOrden = !empty($fechaIngreso) && strtotime($fechaIngreso) !== false
                                ? date('Y-m-d', strtotime($fechaIngreso))
                                : '';
                            $cierreOrden = !empty($fechaCierre) && strtotime($fechaCierre) !== false
                                ? date('Y-m-d', strtotime($fechaCierre))
                                : '';
                        ?>
                        <tr>
                            <td class="ps-4">
                                <?= htmlspecialchars((string) ($orden['folio'] ?? 'Sin folio'), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($nombreCliente !== '' ? $nombreCliente : 'Sin cliente', ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($vehiculo !== '' ? $vehiculo : 'Sin vehículo', ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td data-order="<?= htmlspecialchars($ingresoOrden, ENT_QUOTES, 'UTF-8'); ?>"
                                data-search="<?= htmlspecialchars($ingresoOrden, ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($formatearFecha($fechaIngreso), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td data-order="<?= htmlspecialchars($cierreOrden, ENT_QUOTES, 'UTF-8'); ?>"
                                data-search="<?= htmlspecialchars($cierreOrden, ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($formatearFecha($fechaCierre), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string) ($orden['kilometraje'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td>
                                <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis">
                                    <?= htmlspecialchars($estatus !== '' ? ucfirst($estatus) : 'Sin estatus', ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="orden.php?accion=ver&id=<?= (int) $orden['id_orden']; ?>"
                                        class="btn btn-outline-secondary btn-sm"
                                        title="Ver detalles de la orden de trabajo"
                                        aria-label="Ver detalles de la orden de trabajo">
                                        <i class="fa-solid fa-circle-info"></i>
                                    </a>
                                    <a href="orden.php?accion=ver&id=<?= (int) $orden['id_orden']; ?>&pdf=1"
                                        class="btn btn-outline-danger btn-sm"
                                        title="Generar PDF de la orden de entrada"
                                        aria-label="Generar PDF de la orden de entrada"
                                        target="_blank"
                                        rel="noopener">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($ordens)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="fa-solid fa-clipboard-list fa-2x mb-2 d-block"></i>
                                No hay órdenes de trabajo registradas.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>