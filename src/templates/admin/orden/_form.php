<?php
$datos     = $datos ?? [];
$conceptos = is_array($datos['conceptos'] ?? null) ? $datos['conceptos'] : [];
$servicios = $servicios ?? [];
$vehiculos = $vehiculos ?? [];
$catalogos = $catalogos ?? ['estatuses' => [], 'tipos' => []];
$estatuses = $catalogos['estatuses'];
$tipos = $catalogos['tipos'];
$accion    = $datos['accion'] ?? 'create';
$idOrden   = $datos['id_orden'] ?? $_GET['id'] ?? '';
$e = fn($v) => htmlspecialchars(is_scalar($v) ? (string) $v : '', ENT_QUOTES, 'UTF-8');

// Etiquetas legibles (con acentos) para los valores del enum tipo_cargo.
$etiquetasTipo = [
    'servicio'  => 'Servicio',
    'refaccion' => 'Refacción',
    'mano_obra' => 'Mano de obra',
];
$etiquetaTipo = fn($valor) => $etiquetasTipo[$valor] ?? ucfirst(str_replace('_', ' ', (string) $valor));

$estatusActual = $datos['estatus'] ?? OrdenValidator::ESTATUS_INICIAL;
$fechaIngreso = '';
if ($accion === 'update') {
    $fechaIngresoDato = $datos['fecha_ingreso'] ?? null;
    if (is_string($fechaIngresoDato) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $fechaIngresoDato)) {
        $fechaIngreso = $fechaIngresoDato;
    } else {
        $timestampIngreso = is_string($fechaIngresoDato) && $fechaIngresoDato !== ''
            ? strtotime($fechaIngresoDato)
            : false;
        $fechaIngreso = $timestampIngreso === false
            ? date('Y-m-d\TH:i')
            : date('Y-m-d\TH:i', $timestampIngreso);
    }
}
?>

<div class="my-5 mx-5">
    <div class="mb-4">
        <h2 class="fw-bold mb-1"><?= $accion === 'create' ? 'Registrar Orden' : 'Editar Orden' ?></h2>
        <p class="text-muted mb-0">
            Captura los datos de la orden y los conceptos que se cobrarán.
            <?php if ($accion === 'update' && !empty($datos['folio'])): ?>
                Folio: <strong><?= $e($datos['folio']) ?></strong>
            <?php endif; ?>
        </p>
    </div>

    <form id="form-orden"
          action="orden.php?accion=<?= $e($accion) ?><?= $accion === 'update' ? '&id=' . $e($idOrden) : '' ?>"
          method="post"
          class="card shadow-sm border-0">

        <div class="card-body p-4 p-md-5">

            <!-- DATOS DE LA ORDEN: 4 campos en una sola fila (xl) o 2x2 (md) -->
            <h6 class="text-uppercase text-secondary fw-bold small mb-3">Datos de la orden</h6>
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="id_vehiculo" class="form-label text-secondary">Vehículo <span class="text-danger">*</span></label>
                    <?php if (!empty($datos['id_cita'])): ?>
                        <?php $vehiculoTexto = $datos['vehiculo_texto'] ?? 'Vehículo de la cita'; ?>
                        <input type="text" class="form-control bg-light" id="id_vehiculo"
                               value="<?= $e($vehiculoTexto) ?>" readonly>
                        <input type="hidden" name="data[id_vehiculo]" value="<?= $e($datos['id_vehiculo']) ?>">
                    <?php else: ?>
                        <select class="form-select bg-light js-tomselect" name="data[id_vehiculo]" id="id_vehiculo"
                                data-placeholder="Selecciona un vehículo..." required>
                            <option value=""></option>
                            <?php
                                $vehiculoEnCatalogo = false;
                                foreach ($vehiculos as $vehiculoCandidato) {
                                    if ((string) ($datos['id_vehiculo'] ?? '') === (string) $vehiculoCandidato['id_vehiculo']) {
                                        $vehiculoEnCatalogo = true;
                                        break;
                                    }
                                }
                            ?>
                            <?php if (!empty($datos['id_vehiculo']) && !$vehiculoEnCatalogo): ?>
                                <option value="<?= $e($datos['id_vehiculo']) ?>" selected>
                                    Vehículo previamente seleccionado (no disponible)
                                </option>
                            <?php endif; ?>
                            <?php foreach ($vehiculos as $vehiculo): ?>
                                <?php
                                    $nombreCliente = trim(
                                        ($vehiculo['cliente_nombre'] ?? '') . ' ' .
                                        ($vehiculo['primer_apellido'] ?? '') . ' ' .
                                        ($vehiculo['segundo_apellido'] ?? '')
                                    );
                                    $etiquetaVehiculo = trim(
                                        ($vehiculo['matricula'] ?? '') . ' · ' .
                                        ($vehiculo['marca'] ?? '') . ' ' . ($vehiculo['modelo'] ?? '') .
                                        ($nombreCliente !== '' ? ' · ' . $nombreCliente : '')
                                    );
                                ?>
                                <option value="<?= $e($vehiculo['id_vehiculo']) ?>"
                                    <?= (string) ($datos['id_vehiculo'] ?? '') === (string) $vehiculo['id_vehiculo'] ? 'selected' : '' ?>>
                                    <?= $e($etiquetaVehiculo) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <?php if ($accion === 'update'): ?>
                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="fecha_ingreso" class="form-label text-secondary">Fecha de ingreso <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="data[fecha_ingreso]" value="<?= $e($fechaIngreso) ?>"
                               class="form-control bg-light" id="fecha_ingreso" required>
                    </div>
                <?php endif; ?>

                <div class="col-12 col-md-6 col-xl-<?= $accion === 'update' ? '2' : '4' ?>">
                    <label for="kilometraje" class="form-label text-secondary">Kilometraje</label>
                    <div class="input-group">
                        <input type="number" name="data[kilometraje]" value="<?= $e($datos['kilometraje'] ?? '') ?>"
                               class="form-control bg-light" id="kilometraje" min="0" max="2147483647" step="1" placeholder="0">
                        <span class="input-group-text">km</span>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-xl-<?= $accion === 'update' ? '3' : '4' ?>">
                    <label for="estatus" class="form-label text-secondary">Estatus <span class="text-danger">*</span></label>
                    <select name="data[estatus]" class="form-select bg-light" id="estatus" required>
                        <?php if (!in_array($estatusActual, $estatuses, true)): ?>
                            <option value="<?= $e($estatusActual) ?>" selected>
                                Estatus no válido: <?= $e($estatusActual) ?>
                            </option>
                        <?php endif; ?>
                        <?php foreach ($estatuses as $valor): ?>
                            <option value="<?= $e($valor) ?>" <?= $estatusActual === $valor ? 'selected' : '' ?>>
                                <?= $e(ucfirst(str_replace('_', ' ', $valor))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <hr class="text-secondary-emphasis opacity-25 my-4">

            <!-- CONCEPTOS: título a la izquierda, acciones a la derecha, todo en una línea -->
            <div class="row g-3 align-items-center mb-3">
                <div class="col-12 col-lg-5">
                    <h6 class="text-uppercase text-secondary fw-bold small mb-1">Conceptos</h6>
                    <p class="text-muted small mb-0">Agrega los servicios, refacciones o cargos de esta orden.</p>
                </div>
                <div class="col-12 col-lg-7">
                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <div class="flex-grow-1">
                            <select id="servicio-catalogo" class="form-select bg-light js-tomselect"
                                    aria-label="Agregar servicio del catálogo"
                                    data-placeholder="Agregar servicio del catálogo...">
                                <option value="" data-nombre="" data-precio=""></option>
                                <?php foreach ($servicios as $servicio): ?>
                                    <option value="<?= $e($servicio['id_servicio']) ?>"
                                            data-nombre="<?= $e($servicio['servicio']) ?>"
                                            data-precio="<?= $e($servicio['precio_base']) ?>">
                                        <?= $e($servicio['servicio']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="button" id="btn-agregar-concepto" class="btn btn-outline-primary text-nowrap">
                            <i class="fa-solid fa-plus me-1"></i> Agregar concepto
                        </button>
                    </div>
                </div>
            </div>

            <!-- Encabezados de columna (solo en pantallas medianas o grandes) -->
            <div class="row g-2 d-none d-md-flex text-uppercase text-secondary fw-semibold small mb-1">
                <div class="col-md-3">Concepto</div>
                <div class="col-md-2">Tipo</div>
                <div class="col-md-2">Cantidad</div>
                <div class="col-md-4">Costo unitario</div>
                <div class="col-md-1"></div>
            </div>

            <!-- Las filas se dibujan con JS; las guardadas llegan en data-conceptos -->
            <div id="conceptos"
                 data-conceptos="<?= $e(json_encode(array_values($conceptos), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>"></div>

            <div class="d-flex justify-content-end align-items-center gap-3 border-top pt-3 mt-2">
                <span class="text-secondary">Total</span>
                <span id="orden-total" class="fs-4 fw-bold">$0.00</span>
            </div>
        </div>

        <div class="card-footer bg-white border-top d-flex justify-content-end gap-2 py-3 px-4">
            <a href="orden.php" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" name="enviar" class="btn btn-primary px-4">Guardar</button>
        </div>
    </form>
</div>

<!--
    Plantilla de una fila: __i__ se reemplaza por un índice único en JS.
    En móvil se muestran etiquetas porque los encabezados se ocultan.
-->
<template id="tpl-concepto">
    <div class="row g-2 align-items-start mb-3 js-fila">
        <input type="hidden" name="data[conceptos][__i__][id_servicio]" data-campo="id_servicio" value="">
        <div class="col-12 col-md-3">
            <label class="form-label small text-secondary mb-1 d-md-none">Concepto</label>
            <input type="text" name="data[conceptos][__i__][concepto]" data-campo="concepto"
                   class="form-control bg-light" placeholder="Ej. Cambio de balatas delanteras"
                   aria-label="Concepto" maxlength="200" required>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-secondary mb-1 d-md-none">Tipo</label>
            <select name="data[conceptos][__i__][tipo]" data-campo="tipo" class="form-select bg-light"
                    aria-label="Tipo" required>
                <?php foreach ($tipos as $valor): ?>
                    <option value="<?= $e($valor) ?>"><?= $e($etiquetaTipo($valor)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-secondary mb-1 d-md-none">Cantidad</label>
            <input type="number" name="data[conceptos][__i__][cantidad]" data-campo="cantidad"
                   class="form-control bg-light" min="0.01" max="999999.99" step="0.01" value="1"
                   aria-label="Cantidad" required>
        </div>
        <div class="col-9 col-md-4">
            <label class="form-label small text-secondary mb-1 d-md-none">Costo unitario</label>
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" name="data[conceptos][__i__][costo_unitario]" data-campo="costo_unitario"
                       class="form-control bg-light" min="0" max="99999999.99" step="0.01" placeholder="0.00"
                       aria-label="Costo unitario" required>
            </div>
        </div>
        <div class="col-3 col-md-1 text-end">
            <label class="form-label small mb-1 d-md-none">&nbsp;</label>
            <button type="button" class="btn btn-outline-danger js-quitar" title="Quitar concepto" aria-label="Quitar concepto">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
</template>

<script src="/assets/js/orden-conceptos.js"></script>