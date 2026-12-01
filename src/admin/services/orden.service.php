<?php
require_once __DIR__ . '/../models/orden/orden.class.php';
require_once __DIR__ . '/../models/servicio/servicios.class.php';
require_once __DIR__ . '/../validators/orden.validator.php';
require_once __DIR__ . '/../exceptions/exeptions.php';

class OrdenService {
    public function __construct(private Orden $ordenes, private Servicio $servicios) {}

    public function obtenerConceptos(mixed $idOrden, ?array $conceptosEnviados = null): array {
        $idOrden = OrdenValidator::validarIdOrden($idOrden);
        if (!$this->ordenes->getOne($idOrden)) {
            throw new ReglaException('No se puede completar la operación: la orden no existe.');
        }

        $serviciosCita = $this->ordenes->getServiciosCita($idOrden);
        $conceptos = $conceptosEnviados ?? $this->ordenes->getDetalles($idOrden);
        return $this->combinarServiciosCita(
            $this->asociarServiciosCita($conceptos, $serviciosCita),
            $serviciosCita
        );
    }

    public function actualizar(mixed $idOrden, array $data): void {
        $idOrden = OrdenValidator::validarIdOrden($idOrden);
        if (!$this->ordenes->getOne($idOrden)) {
            throw new ReglaException('No se puede completar la operación: la orden no existe.');
        }

        $serviciosCita = $this->ordenes->getServiciosCita($idOrden);
        $data['conceptos'] = $this->asociarServiciosCita(
            $data['conceptos'] ?? [],
            $serviciosCita
        );
        $datosValidados = OrdenValidator::validar($data);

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

        $datosValidados['conceptos'] = $this->combinarServiciosCita(
            $datosValidados['conceptos'],
            $serviciosCita
        );
        $this->ordenes->actualizarConDetalles($idOrden, $datosValidados);
    }

    private function asociarServiciosCita(array $conceptos, array $serviciosCita): array {
        $serviciosPorNombre = [];
        foreach ($serviciosCita as $servicio) {
            $serviciosPorNombre[mb_strtolower(trim($servicio['servicio']))] = (int) $servicio['id_servicio'];
        }

        foreach ($conceptos as &$concepto) {
            if (
                is_array($concepto) &&
                ($concepto['tipo'] ?? null) === 'servicio' &&
                empty($concepto['id_servicio'])
            ) {
                $nombre = mb_strtolower(trim((string) ($concepto['concepto'] ?? '')));
                if (isset($serviciosPorNombre[$nombre])) {
                    $concepto['id_servicio'] = $serviciosPorNombre[$nombre];
                }
            }
        }
        unset($concepto);

        return $conceptos;
    }

    private function combinarServiciosCita(array $conceptos, array $serviciosCita): array {
        $serviciosPorId = [];
        foreach ($serviciosCita as $servicio) {
            $serviciosPorId[(int) $servicio['id_servicio']] = $servicio;
        }

        $detallesPorId = [];
        $otrosConceptos = [];
        foreach ($conceptos as $concepto) {
            if (!is_array($concepto)) {
                continue;
            }
            $idServicio = filter_var($concepto['id_servicio'] ?? null, FILTER_VALIDATE_INT);
            if ($idServicio !== false && isset($serviciosPorId[$idServicio])) {
                $detallesPorId[$idServicio] = $concepto;
            } else {
                $concepto['precio_bloqueado'] = false;
                $otrosConceptos[] = $concepto;
            }
        }

        $resultado = [];
        foreach ($serviciosPorId as $idServicio => $servicio) {
            $concepto = array_merge([
                'concepto' => $servicio['servicio'],
                'tipo' => 'servicio',
                'id_servicio' => $idServicio,
                'cantidad' => '1.00',
                'costo_unitario' => $servicio['precio_base'],
            ], $detallesPorId[$idServicio] ?? []);
            $concepto['concepto'] = $servicio['servicio'];
            $concepto['tipo'] = 'servicio';
            $concepto['id_servicio'] = $idServicio;
            $concepto['costo_unitario'] = $servicio['precio_base'];
            $concepto['precio_bloqueado'] = true;
            $resultado[] = $concepto;
        }

        return array_merge($resultado, $otrosConceptos);
    }
}
