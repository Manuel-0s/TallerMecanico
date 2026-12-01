<?php
require_once __DIR__ . '/../models/cita/cita.class.php';
require_once __DIR__ . '/../validators/cita.validator.php';
require_once __DIR__ . '/../exceptions/exeptions.php';

class CitaService {
    public function __construct(private Cita $citas) {}

    public function agendar(array $data, string $tipoRegistro): void {
        $this->validarExistencia($data['id_cita'] ?? null);
        CitaValidator::validar($data);
        $this->asegurarFechaNoPasada($data['fecha']);
        $data = $this->separarFechaHora($data);

        $data['estatus'] = 'programada';

        $tipoRegistro === 'nuevo'
            ? $this->citas->createNew($data)
            : $this->citas->createExist($data);
    }

    public function actualizar(mixed $id, array $data): void {
        $this->validarExistencia($id);
        CitaValidator::validar($data, true);
        $data = $this->separarFechaHora($data);
        $this->citas->update($id, $data);
    }

    private function separarFechaHora(array $data): array {
        $valorFecha = $data['fecha'] ?? null;
        $fechaHora = is_string($valorFecha)
            ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $valorFecha)
            : false;

        if (!$fechaHora || $fechaHora->format('Y-m-d\TH:i') !== $valorFecha) {
            throw new ValidacionException(['fecha' => 'La fecha y hora no son válidas.']);
        }

        $data['fecha'] = $fechaHora->format('Y-m-d');
        $data['hora'] = $fechaHora->format('H:i:s');

        return $data;
    }

    private function asegurarFechaNoPasada(string $fecha): void {
        if (strtotime($fecha) < strtotime('today')) {
            throw new ReglaException('No se puede agendar una cita en una fecha pasada.');
        }
    }
    

    function generateOrder($id): void {
        $this->validarExistencia($id);
        try {
            $this->citas->generarOrden($id);
        } catch (Exception $e) {
            throw new ReglaException('No se pudo generar la orden de trabajo: ' . $e->getMessage());
        }
    }

    public function validarExistencia($id) {

        if (!$this->citas->existeCita($id)) {
            throw new ReglaException('No se puede completar la operación: la cita no existe.');
        }

        return $id;
    }
}