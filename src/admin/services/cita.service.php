<?php
require_once __DIR__ . '/../models/cita/cita.class.php';
require_once __DIR__ . '/../models/orden/orden.class.php';
require_once __DIR__ . '/../models/vehiculo/vehiculo.class.php';
require_once __DIR__ . '/../models/servicio/servicios.class.php';
require_once __DIR__ . '/../validators/cita.validator.php';
require_once __DIR__ . '/../exceptions/exeptions.php';
require_once __DIR__ . '/orden.service.php';

class CitaService {
    public function __construct(private Cita $citas) {}

    public function agendar(array $data, string $tipoRegistro): void {
        if (!in_array($tipoRegistro, ['nuevo', 'existente'], true)) {
            throw new ValidacionException(['tipo_registro' => 'El tipo de registro no es válido.']);
        }

        if ($tipoRegistro === 'nuevo') {
            foreach (['nombre', 'primer_apellido', 'segundo_apellido', 'telefono', 'correo', 'matricula', 'marca', 'modelo', 'anio', 'observaciones'] as $campo) {
                if (is_string($data[$campo] ?? null)) {
                    $data[$campo] = trim($data[$campo]);
                }
            }
            if (is_string($data['matricula'] ?? null)) {
                $data['matricula'] = strtoupper($data['matricula']);
            }
        }

        CitaValidator::validar($data, false, $tipoRegistro === 'nuevo');
        $this->asegurarFechaNoPasada($data['fecha']);
        $data = $this->separarFechaHora($data);

        $this->asegurarHorarioDisponible($data);

        $data['estatus'] = 'programada';

        try {
            $tipoRegistro === 'nuevo'
                ? $this->citas->createNew($data)
                : $this->citas->createExist($data);
        } catch (PDOException $e) {
            $this->convertirConflictoHorario($e);
        }
    }

    public function actualizar(mixed $id, array $data): void {
        $this->validarExistencia($id);
        CitaValidator::validar($data, true);
        $data = $this->separarFechaHora($data);
        $this->asegurarHorarioDisponible($data, (int) $id);

        try {
            $this->citas->update($id, $data);
        } catch (PDOException $e) {
            $this->convertirConflictoHorario($e);
        }
    }

    private function asegurarHorarioDisponible(array $data, ?int $idExcluir = null): void {
        if (
            ($data['estatus'] ?? 'programada') !== 'cancelada' &&
            $this->citas->existeCitaActivaEnHorario($data['fecha'], $data['hora'], $idExcluir)
        ) {
            throw new ValidacionException([
                'fecha' => 'Ya existe una cita activa en esa fecha y hora. Selecciona otro horario.',
            ]);
        }
    }

    private function convertirConflictoHorario(PDOException $e): void {
        if (
            $e->getCode() === '23505' &&
            str_contains($e->getMessage(), 'uq_cita_fecha_hora_activa')
        ) {
            throw new ValidacionException([
                'fecha' => 'Ya existe una cita activa en esa fecha y hora. Selecciona otro horario.',
            ]);
        }

        throw $e;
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
    

    public function generateOrder($id): array {
        $id = $this->validarExistencia($id);
        $ordenService = new OrdenService(
            new Orden(),
            new Vehiculo(),
            new Servicio(),
            $this->citas
        );
        return $ordenService->generarDesdeCita($id, $_SESSION['usuario']['id_empleado'] ?? null);
    }

    public function cancelar(mixed $id): void {
        $id = $this->validarExistencia($id);
        if (!$this->citas->cancelarProgramada($id)) {
            throw new ReglaException('Solo se pueden cancelar citas que siguen programadas.');
        }
    }

    public function validarExistencia($id) {

        if (!$this->citas->existeCita($id)) {
            throw new ReglaException('No se puede completar la operación: la cita no existe.');
        }

        return $id;
    }
}