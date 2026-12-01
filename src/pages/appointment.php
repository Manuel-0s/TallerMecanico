<?php
require_once __DIR__ . '/../admin/models/cita/cita.class.php';
require_once __DIR__ . '/../admin/models/servicio/servicios.class.php';
require_once __DIR__ . '/../admin/services/cita.service.php';
require_once __DIR__ . '/../helpers/mail.php';
require_once __DIR__ . '/../helpers/emailTemplate.php';

$titulo = 'Agendar cita';
$paginaActual = '';
$citaService = new CitaService(new Cita());
$servicios = (new Servicio())->getAll();
$datos = is_array($_POST['data'] ?? null) ? $_POST['data'] : [];
$alerta = null;
$confirmada = false;
$correoEnviado = false;
$pasoInicial = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $citaService->agendar($datos, 'nuevo');
        $confirmada = true;

        $fechaHora = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $datos['fecha']);
        $idsServicios = array_map('strval', $datos['id_servicio']);
        $serviciosSolicitados = array_values(array_map(
            static fn(array $servicio): string => (string) $servicio['servicio'],
            array_filter(
                $servicios,
                static fn(array $servicio): bool => in_array((string) $servicio['id_servicio'], $idsServicios, true)
            )
        ));
        $nombreCliente = trim(implode(' ', array_filter([
            $datos['nombre'] ?? '',
            $datos['primer_apellido'] ?? '',
            $datos['segundo_apellido'] ?? '',
        ], static fn($parte): bool => is_string($parte) && $parte !== '')));

        $correoEnviado = (new Mail())->enviar(
            [$datos['correo']],
            'Solicitud de cita recibida - Taller Mecánico',
            plantillaConfirmacionCita(
                $nombreCliente,
                $fechaHora->format('d/m/Y'),
                $fechaHora->format('H:i'),
                strtoupper($datos['matricula']),
                trim($datos['marca'] . ' ' . $datos['modelo']),
                $serviciosSolicitados,
                $datos['observaciones'] ?? ''
            )
        );
        if (!$correoEnviado) {
            error_log('No se pudo enviar el correo de confirmación de la solicitud de cita.');
        }

        $datos = [];
    } catch (ReglaException $e) {
        $alerta = $e->getMessage();

        if ($e instanceof ValidacionException) {
            $pasoInicial = 3;
            $pasosPorCampo = [
                'nombre' => 0,
                'primer_apellido' => 0,
                'segundo_apellido' => 0,
                'telefono' => 0,
                'correo' => 0,
                'matricula' => 1,
                'marca' => 1,
                'modelo' => 1,
                'anio' => 1,
                'fecha' => 2,
                'id_servicio' => 3,
                'observaciones' => 3,
            ];
            foreach (array_keys($e->getErrores()) as $campo) {
                $pasoInicial = min($pasoInicial, $pasosPorCampo[$campo] ?? 0);
            }
        } else {
            $pasoInicial = 2;
        }
    }
}

$e = static function ($valor): string {
    return htmlspecialchars(is_scalar($valor) ? (string) $valor : '', ENT_QUOTES, 'UTF-8');
};
$seleccionados = [];
if (is_array($datos['id_servicio'] ?? null)) {
    foreach ($datos['id_servicio'] as $idServicio) {
        if (is_scalar($idServicio)) {
            $seleccionados[] = (string) $idServicio;
        }
    }
}
$fechaMinima = date('Y-m-d\TH:i');
$titulosPasos = [
    'Datos del cliente',
    'Datos del vehículo',
    'Fecha y hora',
    'Servicios y observaciones',
];
$tituloPasoInicial = $titulosPasos[$pasoInicial];

include __DIR__ . '/../templates/public/header.php';
?>

<section class="section bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-9 col-xl-8">
                <div class="text-center mb-4">
                    <h1 class="display-6 fw-bold">Agenda tu cita</h1>
                    <p class="text-secondary mb-0">Completa los datos en cuatro pasos para solicitar tu cita.</p>
                </div>

                <?php if ($confirmada): ?>
                    <div class="alert alert-success text-center" role="status">
                        <h2 class="h5 alert-heading">Solicitud recibida</h2>
                        <?php if ($correoEnviado): ?>
                            <p class="mb-0">Registramos tu cita y enviamos los detalles a tu correo. Nos pondremos en contacto contigo para confirmar la cita.</p>
                        <?php else: ?>
                            <p class="mb-0">Registramos tu cita, pero no pudimos enviar el correo de confirmación. Nos pondremos en contacto contigo para confirmar la cita.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 p-md-5">
                            <?php if ($alerta !== null): ?>
                                <div id="error-cita" class="alert alert-danger" role="alert"><?= $e($alerta) ?></div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-secondary" id="paso-texto">Paso <?= $pasoInicial + 1 ?> de 4</span>
                                <span class="small fw-semibold" id="paso-titulo"><?= $e($tituloPasoInicial) ?></span>
                            </div>
                            <div class="progress mb-4" role="progressbar" aria-label="Progreso de la cita"
                                 aria-valuemin="1" aria-valuemax="4" aria-valuenow="<?= $pasoInicial + 1 ?>">
                                <div class="progress-bar" id="paso-progreso"
                                     style="width: <?= (($pasoInicial + 1) * 25) ?>%"></div>
                            </div>

                            <form id="formulario-cita" action="/pages/appointment.php" method="post"
                                  data-paso-inicial="<?= $pasoInicial ?>" novalidate>
                                <section data-paso="0" <?= $pasoInicial !== 0 ? 'class="d-none"' : '' ?>>
                                    <h2 class="h5 fw-bold mb-3">Datos del cliente y contacto</h2>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="nombre" class="form-label">Nombre</label>
                                            <input id="nombre" name="data[nombre]" type="text"
                                                   class="form-control" value="<?= $e($datos['nombre'] ?? '') ?>"
                                                   minlength="1" maxlength="50"
                                                   pattern="[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s]+" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="primer-apellido" class="form-label">Primer apellido</label>
                                            <input id="primer-apellido" name="data[primer_apellido]" type="text"
                                                   class="form-control" value="<?= $e($datos['primer_apellido'] ?? '') ?>"
                                                   minlength="1" maxlength="50"
                                                   pattern="[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s]+" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="segundo-apellido" class="form-label">Segundo apellido</label>
                                            <input id="segundo-apellido" name="data[segundo_apellido]" type="text"
                                                   class="form-control" value="<?= $e($datos['segundo_apellido'] ?? '') ?>"
                                                   maxlength="50" pattern="[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s]*">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="telefono" class="form-label">Teléfono</label>
                                            <input id="telefono" name="data[telefono]" type="tel"
                                                   class="form-control" value="<?= $e($datos['telefono'] ?? '') ?>"
                                                   minlength="10" maxlength="15" pattern="[0-9]{10,15}"
                                                   placeholder="4611234567" required>
                                        </div>
                                        <div class="col-12">
                                            <label for="correo" class="form-label">Correo electrónico</label>
                                            <input id="correo" name="data[correo]" type="email"
                                                   class="form-control" value="<?= $e($datos['correo'] ?? '') ?>"
                                                   maxlength="254" autocomplete="email" required>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end mt-4">
                                        <button type="button" class="btn btn-primary" data-siguiente>
                                            Continuar <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </section>

                                <section data-paso="1" <?= $pasoInicial !== 1 ? 'class="d-none"' : '' ?>>
                                    <h2 class="h5 fw-bold mb-3">Datos del vehículo</h2>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="matricula" class="form-label">Matrícula</label>
                                            <input id="matricula" name="data[matricula]" type="text"
                                                   class="form-control text-uppercase" value="<?= $e($datos['matricula'] ?? '') ?>"
                                                   minlength="6" maxlength="10" pattern="[A-Za-z0-9-]{6,10}"
                                                   placeholder="ABC-123" autocapitalize="characters" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="marca" class="form-label">Marca</label>
                                            <input id="marca" name="data[marca]" type="text"
                                                   class="form-control" value="<?= $e($datos['marca'] ?? '') ?>"
                                                   maxlength="50" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="modelo" class="form-label">Modelo</label>
                                            <input id="modelo" name="data[modelo]" type="text"
                                                   class="form-control" value="<?= $e($datos['modelo'] ?? '') ?>"
                                                   maxlength="50" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="anio" class="form-label">Año</label>
                                            <input id="anio" name="data[anio]" type="text"
                                                   class="form-control" value="<?= $e($datos['anio'] ?? '') ?>"
                                                   minlength="4" maxlength="4" pattern="(19|20)[0-9]{2}"
                                                   placeholder="2020" required>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-outline-secondary" data-anterior>
                                            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Anterior
                                        </button>
                                        <button type="button" class="btn btn-primary" data-siguiente>
                                            Continuar <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </section>

                                <section data-paso="2" <?= $pasoInicial !== 2 ? 'class="d-none"' : '' ?>>
                                    <h2 class="h5 fw-bold mb-3">Fecha y hora</h2>
                                    <div class="mb-3">
                                        <label for="fecha" class="form-label">¿Cuándo te gustaría venir?</label>
                                        <input id="fecha" name="data[fecha]" type="datetime-local"
                                               class="form-control" value="<?= $e($datos['fecha'] ?? '') ?>"
                                               min="<?= $e($fechaMinima) ?>" required>
                                        <div class="form-text">La fecha no puede ser anterior a hoy.</div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-outline-secondary" data-anterior>
                                            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Anterior
                                        </button>
                                        <button type="button" class="btn btn-primary" data-siguiente>
                                            Continuar <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </section>

                                <section data-paso="3" <?= $pasoInicial !== 3 ? 'class="d-none"' : '' ?>>
                                    <h2 class="h5 fw-bold mb-3">Servicios y observaciones</h2>
                                    <fieldset class="mb-4">
                                        <legend class="form-label">Selecciona los servicios que necesitas</legend>
                                        <?php if ($servicios): ?>
                                            <div class="row g-3">
                                                <?php foreach ($servicios as $servicio): ?>
                                                    <?php
                                                        $idServicio = (int) $servicio['id_servicio'];
                                                        $idInput = 'servicio-' . $idServicio;
                                                        $seleccionado = in_array((string) $idServicio, $seleccionados, true);
                                                    ?>
                                                    <div class="col-md-6">
                                                        <input class="btn-check" type="checkbox"
                                                               name="data[id_servicio][]"
                                                               id="<?= $e($idInput) ?>"
                                                               value="<?= $idServicio ?>"
                                                               <?= $seleccionado ? 'checked' : '' ?>>
                                                        <label class="btn btn-outline-primary w-100 h-100 text-start p-3"
                                                               for="<?= $e($idInput) ?>">
                                                            <span class="d-block fw-semibold"><?= $e($servicio['servicio']) ?></span>
                                                            <span class="badge bg-light text-dark border mt-2">
                                                                $<?= number_format((float) $servicio['precio_base'], 2) ?>
                                                            </span>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-info mb-0" role="status">
                                                No hay servicios disponibles para seleccionar en este momento.
                                            </div>
                                        <?php endif; ?>
                                        <div id="error-servicios" class="invalid-feedback d-block d-none" role="alert">
                                            Selecciona al menos un servicio.
                                        </div>
                                    </fieldset>

                                    <div class="mb-3">
                                        <label for="observaciones" class="form-label">Observaciones</label>
                                        <textarea id="observaciones" name="data[observaciones]"
                                                  class="form-control" rows="3" maxlength="255"
                                                  placeholder="Describe algún síntoma o detalle que debamos conocer."><?= $e($datos['observaciones'] ?? '') ?></textarea>
                                        <div class="form-text">Máximo 255 caracteres.</div>
                                    </div>

                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-outline-secondary" data-anterior>
                                            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Anterior
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fa-solid fa-calendar-check me-1" aria-hidden="true"></i>Solicitar cita
                                        </button>
                                    </div>
                                </section>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="/assets/js/cita-pasos.js" defer></script>

<?php include __DIR__ . '/../templates/public/footer.php'; ?>
