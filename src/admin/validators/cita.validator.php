<?php
require_once __DIR__ . '/../exceptions/exeptions.php';

class CitaValidator {
    public const ESTATUS = ['programada', 'atendida', 'cancelada'];

    public static function validar(array $data, bool $esActualizacion = false): void {
        $errores = [];
        $fecha = $data['fecha'] ?? null;

        if (!is_string($fecha) || trim($fecha) === '' || strtotime($fecha) === false) {
            $errores['fecha'] = 'La fecha no es válida.';
        }
        if (!$esActualizacion && (empty($data['id_servicio']) || !is_array($data['id_servicio']))) {
            $errores['id_servicio'] = 'Selecciona al menos un servicio.';
        }
        if ($esActualizacion && !isset($data['estatus'])) {
            $errores['estatus'] = 'El estatus es obligatorio.';
        } elseif (isset($data['estatus']) && !in_array($data['estatus'], self::ESTATUS, true)) {
            $errores['estatus'] = 'El estatus no es válido.';
        }
        if (isset($data['id_servicio']) && !is_array($data['id_servicio'])) {
            $errores['id_servicio'] = 'Los servicios seleccionados no son válidos.';
        }

        if ($errores) {
            throw new ValidacionException($errores);
        }
    }
}