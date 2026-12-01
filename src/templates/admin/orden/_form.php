<?php
$datos     = $datos ?? [];
$conceptos = is_array($datos['conceptos'] ?? null) ? $datos['conceptos'] : [];
$servicios = $servicios ?? [];
$accion    = $datos['accion'] ?? 'create';
$idOrden   = $datos['id_orden'] ?? $_GET['id'] ?? '';
$e = fn($v) => htmlspecialchars(is_scalar($v) ? (string) $v : '', ENT_QUOTES, 'UTF-8');

$estatuses = [
    'abierta'    => 'Abierta',
    'en_proceso' => 'En proceso',
    'terminada'  => 'Terminada',
    'entregada'  => 'Entregada',
    'cancelada'  => 'Cancelada',
];
$tipos = [
    'servicio'  => 'Servicio',
    'refaccion' => 'Refacción',
    'mano_obra' => 'Mano de obra',
    'otro'      => 'Otro',
];

$estatusActual = $datos['estatus'] ?? 'abierta';
$fechaIngresoDato = $datos['fecha_ingreso'] ?? null;
$timestampIngreso = is_string($fechaIngresoDato) && $fechaIngresoDato !== ''
    ? strtotime($fechaIngresoDato)
    : false;
$fechaIngreso = $timestampIngreso === false
    ? date('Y-m-d\TH:i')
    : date('Y-m-d\TH:i', $timestampIngreso);
?>

<div class="my-5 mx-5">
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Actualizar Orden</h2>
        <p class="text-muted mb-0">
            Captura los datos de la orden y los conceptos que se cobrarán.
            <?php if ($accion === 'update' && !empty($datos['folio'])): ?>
                Folio: <strong><?= $e($datos['folio']) ?></strong>
            <?php endif; ?>
        </p>
    </div>

    <form id="form-orden"
          action="orden.php?accion=update&id=<?= $e($idOrden) ?>"
          method="post"
          class="card shadow-sm border-0">

        <div class="card-body p-4 p-md-5">

            <!-- DATOS DE LA ORDEN -->
            <h6 class="text-uppercase text-secondary fw-bold small mb-3">Datos de la orden</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="fecha_ingreso" class="form-label text-secondary">Fecha de ingreso <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="data[fecha_ingreso]" value="<?= $e($fechaIngreso) ?>"
                           class="form-control bg-light" id="fecha_ingreso" required>
                </div>

                <div class="col-md-4">
                    <label for="kilometraje" class="form-label text-secondary">Kilometraje</label>
                    <div class="input-group">
                        <input type="number" name="data[kilometraje]" value="<?= $e($datos['kilometraje'] ?? '') ?>"
                               class="form-control bg-light" id="kilometraje" min="0" max="2000000" step="1" placeholder="0">
                        <span class="input-group-text">km</span>
                    </div>
                </div>

                <div class="col-md-4">
                    <label for="estatus" class="form-label text-secondary">Estatus <span class="text-danger">*</span></label>
                    <select name="data[estatus]" class="form-select bg-light" id="estatus" required>
                        <?php foreach ($estatuses as $valor => $texto): ?>
                            <option value="<?= $e($valor) ?>" <?= $estatusActual === $valor ? 'selected' : '' ?>><?= $e($texto) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <hr class="text-secondary-emphasis opacity-25 my-4">

            <!-- CONCEPTOS -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="text-uppercase text-secondary fw-bold small mb-1">Conceptos</h6>
                    <p class="text-muted small mb-0">Agrega los servicios, refacciones o cargos de esta orden.</p>
                </div>
                <button type="button" id="btn-agregar-concepto" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-plus me-1"></i> Agregar concepto
                </button>
            </div>

            <!-- Encabezados (solo en pantallas medianas o grandes) -->
            <div class="row g-2 d-none d-md-flex text-uppercase text-secondary fw-semibold small mb-1">
                <div class="col-md-5">Concepto</div>
                <div class="col-md-2">Tipo</div>
                <div class="col-md-2">Cantidad</div>
                <div class="col-md-2">Costo unitario</div>
                <div class="col-md-1"></div>
            </div>

            <!-- Las filas se dibujan con JS; las guardadas llegan en data-conceptos -->
            <div id="conceptos"
                 data-conceptos="<?= $e(json_encode(array_values($conceptos), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>"></div>

            <div class="d-flex justify-content-end align-items-center gap-3 border-top pt-3 mt-3">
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

<!-- Plantilla de una fila: __i__ se reemplaza por un índice único en JS -->
<template id="tpl-concepto">
    <div class="row g-2 align-items-center mb-2 js-fila">
        <div class="col-12 col-md-5">
            <input type="text" name="data[conceptos][__i__][concepto]" data-campo="concepto"
                   class="form-control bg-light" placeholder="Ej. Cambio de balatas delanteras"
                   maxlength="200" required>
            <div class="mt-2 js-servicio-container d-none">
                <label for="id-servicio-__i__" class="form-label small text-secondary mb-1">Servicio relacionado</label>
                <select id="id-servicio-__i__" name="data[conceptos][__i__][id_servicio]" data-campo="id_servicio"
                        class="form-select bg-light" disabled>
                    <option value="">Selecciona el servicio relacionado...</option>
                    <?php foreach ($servicios as $servicio): ?>
                        <option value="<?= $e($servicio['id_servicio']) ?>">
                            <?= $e($servicio['servicio']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <select name="data[conceptos][__i__][tipo]" data-campo="tipo" class="form-select bg-light" required>
                <?php foreach ($tipos as $valor => $texto): ?>
                    <option value="<?= $e($valor) ?>"><?= $e($texto) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <input type="number" name="data[conceptos][__i__][cantidad]" data-campo="cantidad"
                   class="form-control bg-light" min="0.01" max="999999.99" step="0.01" value="1" required>
        </div>
        <div class="col-8 col-md-2">
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" name="data[conceptos][__i__][costo_unitario]" data-campo="costo_unitario"
                       class="form-control bg-light" min="0" max="99999999.99" step="0.01" placeholder="0.00" required>
            </div>
        </div>
        <div class="col-4 col-md-1 text-end">
            <button type="button" class="btn btn-outline-danger btn-sm js-quitar" title="Quitar concepto">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
</template>

<script src="/assets/js/orden-conceptos.js"></script>