<?php
require_once __DIR__ . '/../models/orden/orden.class.php';
require_once __DIR__ . '/../models/vehiculo/vehiculo.class.php';
require_once __DIR__ . '/../models/servicio/servicios.class.php';
require_once __DIR__ . '/../models/cita/cita.class.php';
require_once __DIR__ . '/../validators/orden.validator.php';
require_once __DIR__ . '/../exceptions/exeptions.php';
require_once __DIR__ . '/../../helpers/mail.php';
require_once __DIR__ . '/../../helpers/emailTemplate.php';

class OrdenService {
    private Cita $citas;

    public function __construct(
        private Orden $ordenes,
        private Vehiculo $vehiculos,
        private Servicio $servicios,
        ?Cita $citas = null
    ) {
        $this->citas = $citas ?? new Cita();
    }

    public function obtenerCatalogos(): array {
        return $this->ordenes->getCatalogos();
    }

    public function obtenerServicios(): array {
        return $this->ordenes->getServiciosCatalogo();
    }

    public function obtenerVehiculos(): array {
        return $this->ordenes->getVehiculos();
    }

    public function obtenerConceptos(mixed $idOrden): array {
        $idOrden = $this->validarExistencia($idOrden);
        return $this->ordenes->getDetalles($idOrden);
    }

    public function consultarPorFolio(mixed $folio): ?array {
        if (!is_string($folio)) {
            throw new ValidacionException(['folio' => 'Ingresa un folio válido.']);
        }

        $folio = trim($folio);
        if ($folio === '' || mb_strlen($folio) > 80) {
            throw new ValidacionException(['folio' => 'Ingresa un folio válido.']);
        }

        $orden = $this->ordenes->getSeguimientoPorFolio($folio);
        if (!$orden) {
            return null;
        }

        $orden['conceptos'] = $this->ordenes->getDetalles((int) $orden['id_orden']);

        return $orden;
    }

    public function generarDesdeCita(mixed $idCita, mixed $idEmpleado): array {
        $idCita = OrdenValidator::validarIdCita($idCita);
        $resultado = $this->ordenes->generarDesdeCita(
            $idCita,
            OrdenValidator::validarIdEmpleado($idEmpleado)
        );
        $orden = $this->ordenes->getOne($resultado['id_orden']);
        if (!$orden) {
            throw new ReglaException('La orden se generó, pero no se pudieron recuperar sus datos.');
        }

        $resultado['folio'] = $orden['folio'] ?? null;
        $resultado['correo_enviado'] = null;
        if (!$resultado['existente']) {
            $resultado['correo_enviado'] = $this->enviarCorreoOrden($idCita, $orden);
        }

        return $resultado;
    }

    public function create(array $data, mixed $idEmpleado): int {
        if (!array_key_exists('estatus', $data)) {
            $data['estatus'] = OrdenValidator::ESTATUS_INICIAL;
        }
        $datosValidados = OrdenValidator::validar($data, $this->obtenerCatalogos(), false);
        $datosValidados['id_empleado'] = OrdenValidator::validarIdEmpleado($idEmpleado);
        $datosValidados['fecha_cierre'] = $this->fechaCierreInicial($datosValidados['estatus']);
        $this->validarRelaciones($datosValidados);

        return $this->ordenes->create($datosValidados);
    }

    public function update(mixed $idOrden, array $data): void {
        $idOrden = $this->validarExistencia($idOrden);
        $orden = $this->ordenes->getOne($idOrden);
        $this->validarEditable($orden);
        if ($orden['id_cita'] !== null) {
            $data['id_vehiculo'] = $orden['id_vehiculo'];
        }

        $datosValidados = OrdenValidator::validar($data, $this->obtenerCatalogos());
        $this->validarRelaciones($datosValidados);
        $this->ordenes->update($idOrden, $datosValidados);
    }

    public function validarEditable(array $orden): void {
        if (in_array($orden['estatus'], ['terminada', 'entregada'], true)) {
            throw new ReglaException('No se puede modificar una orden cerrada.');
        }
    }

    public function terminar(mixed $idOrden): array {
        $idOrden = OrdenValidator::validarIdOrden($idOrden);
        $this->ordenes->terminar($idOrden);
        return [
            'id_orden' => $idOrden,
            'correo_enviado' => $this->enviarCorreoAutoListo($idOrden),
        ];
    }

    public function validarExistencia(mixed $idOrden): int {
        $idOrden = OrdenValidator::validarIdOrden($idOrden);
        if (!$this->ordenes->getOne($idOrden)) {
            throw new ReglaException('La orden seleccionada no existe.');
        }
        return $idOrden;
    }

    private function validarRelaciones(array $data): void {
        if (!$this->vehiculos->getOne($data['id_vehiculo'])) {
            throw new ValidacionException(['id_vehiculo' => 'El vehículo seleccionado no existe.']);
        }

        foreach ($data['conceptos'] as $indice => $concepto) {
            if ($concepto['id_servicio'] !== null && !$this->servicios->getOne($concepto['id_servicio'])) {
                throw new ValidacionException([
                    "conceptos.$indice.id_servicio" => 'El servicio relacionado ya no existe.'
                ]);
            }
        }
    }

    private function fechaCierreInicial(string $estatus): ?string {
        return in_array($estatus, ['terminada', 'entregada'], true)
            ? date('Y-m-d H:i:s')
            : null;
    }

    private function enviarCorreoOrden(int $idCita, array $orden): bool {
        $cita = $this->citas->getDetalle($idCita);
        $correo = $cita['correo'] ?? null;
        $folio = trim((string) ($orden['folio'] ?? ''));
        if (
            !$cita ||
            !is_string($correo) ||
            filter_var($correo, FILTER_VALIDATE_EMAIL) === false ||
            $folio === ''
        ) {
            error_log('No se pudo enviar el correo de la orden: faltan el correo del cliente o el folio.');
            return false;
        }

        $nombre = trim(implode(' ', array_filter([
            $cita['nombre'] ?? '',
            $cita['primer_apellido'] ?? '',
            $cita['segundo_apellido'] ?? '',
        ], static fn($parte): bool => is_string($parte) && $parte !== '')));
        $vehiculo = trim(implode(' ', array_filter([
            $cita['marca'] ?? '',
            $cita['modelo'] ?? '',
            $cita['anio'] ?? '',
        ], static fn($parte): bool => is_string($parte) && $parte !== '')));
        $servicios = array_column($this->citas->getServiciosDetalle($idCita), 'servicio');

        $enviado = (new Mail())->enviar(
            [$correo],
            'Orden de trabajo ' . $folio . ' - Taller Mecánico',
            plantillaOrdenCreada(
                $nombre,
                $folio,
                $vehiculo,
                (string) ($cita['matricula'] ?? ''),
                $servicios
            )
        );
        if (!$enviado) {
            error_log('No se pudo enviar el correo de la orden de trabajo ' . $folio . '.');
        }

        return $enviado;
    }

    private function enviarCorreoAutoListo(int $idOrden): bool {
        $datos = $this->ordenes->getDatosClienteOrden($idOrden);
        if (!is_array($datos)) {
            error_log('No se pudo enviar el aviso de auto listo: no se encontraron los datos del cliente.');
            return false;
        }

        $correo = $datos['correo'] ?? null;
        if (
            !is_string($correo) ||
            filter_var($correo, FILTER_VALIDATE_EMAIL) === false
        ) {
            error_log('No se pudo enviar el aviso de auto listo: falta un correo válido del cliente.');
            return false;
        }

        $nombre = trim(implode(' ', array_filter([
            $datos['nombre'] ?? '',
            $datos['primer_apellido'] ?? '',
            $datos['segundo_apellido'] ?? '',
        ], static fn($parte): bool => is_string($parte) && $parte !== '')));
        $vehiculo = trim(implode(' ', array_filter([
            $datos['marca'] ?? '',
            $datos['modelo'] ?? '',
            $datos['anio'] ?? '',
        ], static fn($parte): bool => is_string($parte) && $parte !== '')));

        $enviado = (new Mail())->enviar(
            [$correo],
            '¡Tu auto está listo! - Taller Mecánico',
            plantillaAutoListo(
                $nombre,
                $vehiculo,
                (string) ($datos['matricula'] ?? '')
            )
        );
        if (!$enviado) {
            error_log('No se pudo enviar el aviso de auto listo para la orden ' . $idOrden . '.');
        }

        return $enviado;
    }
}
