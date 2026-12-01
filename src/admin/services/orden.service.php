<?php
require_once __DIR__ . '/../models/orden/orden.class.php';
require_once __DIR__ . '/../models/servicio/servicios.class.php';
require_once __DIR__ . '/../validators/orden.validator.php';
require_once __DIR__ . '/../exceptions/exeptions.php';

class OrdenService {
    public function __construct(private Orden $ordenes, private Servicio $servicios) {}

    public function actualizar(mixed $idOrden, array $data): void {
        $idOrden = OrdenValidator::validarIdOrden($idOrden);
        $datosValidados = OrdenValidator::validar($data);

        if (!$this->ordenes->getOne($idOrden)) {
            throw new ReglaException('No se puede completar la operación: la orden no existe.');
        }

        foreach ($datosValidados['conceptos'] as $indice => $concepto) {
            if (
                $concepto['id_servicio'] !== null &&
                !$this->servicios->getOne($concepto['id_servicio'])
            ) {
                throw new ValidacionException([
                    "conceptos.$indice.id_servicio" => 'El servicio seleccionado no existe.'
                ]);
            }
        }

        $this->ordenes->actualizarConDetalles($idOrden, $datosValidados);
    }
}
