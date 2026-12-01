<?php
require_once __DIR__ . '/../models/orden/orden.class.php';
require_once __DIR__ . '/../models/vehiculo/vehiculo.class.php';
require_once __DIR__ . '/../models/servicio/servicios.class.php';
require_once __DIR__ . '/../validators/orden.validator.php';
require_once __DIR__ . '/../exceptions/exeptions.php';

class OrdenService {
    public function __construct(
        private Orden $ordenes,
        private Vehiculo $vehiculos,
        private Servicio $servicios
    ) {}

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

    public function generarDesdeCita(mixed $idCita, mixed $idEmpleado): array {
        return $this->ordenes->generarDesdeCita(
            OrdenValidator::validarIdCita($idCita),
            OrdenValidator::validarIdEmpleado($idEmpleado)
        );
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

    public function terminar(mixed $idOrden): int {
        $idOrden = OrdenValidator::validarIdOrden($idOrden);
        $this->ordenes->terminar($idOrden);
        return $idOrden;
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
}
