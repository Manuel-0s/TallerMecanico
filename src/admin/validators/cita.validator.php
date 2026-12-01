<?php
require_once __DIR__ . '/../exceptions/exeptions.php';

class CitaValidator {
    public const ESTATUS = ['programada', 'atendida', 'cancelada'];

    public static function validar(
        array $data,
        bool $esActualizacion = false,
        bool $clienteNuevo = false
    ): void {
        $errores = [];
        $fecha = $data['fecha'] ?? null;

        if (!is_string($fecha) || trim($fecha) === '' || strtotime($fecha) === false) {
            $errores['fecha'] = 'La fecha no es válida.';
        }
        if (!$esActualizacion && (empty($data['id_servicio']) || !is_array($data['id_servicio']))) {
            $errores['id_servicio'] = 'Selecciona al menos un servicio.';
        }
        if (!$esActualizacion && isset($data['id_servicio']) && is_array($data['id_servicio'])) {
            foreach ($data['id_servicio'] as $idServicio) {
                $idValidado = is_scalar($idServicio)
                    ? filter_var($idServicio, FILTER_VALIDATE_INT)
                    : false;
                if ($idValidado === false || $idValidado < 1) {
                    $errores['id_servicio'] = 'Los servicios seleccionados no son válidos.';
                    break;
                }
            }
        }
        if (!$esActualizacion && !$clienteNuevo) {
            $idVehiculoOriginal = $data['id_vehiculo'] ?? null;
            $idVehiculo = is_scalar($idVehiculoOriginal)
                ? filter_var($idVehiculoOriginal, FILTER_VALIDATE_INT)
                : false;
            if ($idVehiculo === false || $idVehiculo < 1) {
                $errores['id_vehiculo'] = 'Selecciona un vehículo válido.';
            }
        }
        if ($clienteNuevo) {
            foreach (['nombre', 'primer_apellido'] as $campo) {
                $valor = $data[$campo] ?? null;
                if (
                    !is_string($valor) ||
                    trim($valor) === '' ||
                    mb_strlen(trim($valor)) > 50 ||
                    !preg_match('/^[\p{L}\s]+$/u', trim($valor))
                ) {
                    $errores[$campo] = 'El nombre y el primer apellido son obligatorios y deben contener solo letras.';
                }
            }

            $segundoApellido = $data['segundo_apellido'] ?? '';
            if (
                !is_string($segundoApellido) ||
                mb_strlen($segundoApellido) > 50 ||
                ($segundoApellido !== '' && !preg_match('/^[\p{L}\s]+$/u', $segundoApellido))
            ) {
                $errores['segundo_apellido'] = 'El segundo apellido no es válido.';
            }

            $telefono = $data['telefono'] ?? null;
            if (!is_string($telefono) || !preg_match('/^[0-9]{10,15}$/D', $telefono)) {
                $errores['telefono'] = 'El teléfono debe contener entre 10 y 15 dígitos.';
            }

            $correo = $data['correo'] ?? null;
            if (
                !is_string($correo) ||
                strlen($correo) > 254 ||
                filter_var($correo, FILTER_VALIDATE_EMAIL) === false
            ) {
                $errores['correo'] = 'El correo electrónico no es válido.';
            }

            $matricula = $data['matricula'] ?? null;
            if (!is_string($matricula) || !preg_match('/^[A-Z0-9-]{6,10}$/D', $matricula)) {
                $errores['matricula'] = 'La matrícula debe tener entre 6 y 10 letras, números o guiones.';
            }

            foreach (['marca', 'modelo'] as $campo) {
                $valor = $data[$campo] ?? null;
                if (!is_string($valor) || trim($valor) === '' || mb_strlen(trim($valor)) > 50) {
                    $errores[$campo] = 'La marca y el modelo son obligatorios y no deben exceder 50 caracteres.';
                }
            }

            $anio = $data['anio'] ?? null;
            if (!is_string($anio) || !preg_match('/^(19|20)[0-9]{2}$/D', $anio)) {
                $errores['anio'] = 'El año debe tener cuatro dígitos entre 1900 y 2099.';
            }
        }

        $observaciones = $data['observaciones'] ?? '';
        if (!is_string($observaciones) || mb_strlen($observaciones) > 255) {
            $errores['observaciones'] = 'Las observaciones no deben exceder 255 caracteres.';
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