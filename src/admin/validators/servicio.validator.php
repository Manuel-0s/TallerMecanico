<?php
require_once __DIR__ . '/../exceptions/exeptions.php';

class ServicioValidator {
    public static function validar(array $data): void {
        $errores = [];
        $servicio = $data['servicio'] ?? null;
        $descripcion = $data['descripcion'] ?? null;
        $precioBase = $data['precio_base'] ?? null;

        if (!is_string($servicio) || trim($servicio) === '' || strlen($servicio) > 100) {
            $errores['servicio'] = 'El nombre del servicio es obligatorio y no debe exceder 100 caracteres.';
        }

        if (!is_string($descripcion) || trim($descripcion) === '' || strlen($descripcion) > 150) {
            $errores['descripcion'] = 'La descripción es obligatoria y no debe exceder 150 caracteres.';
        }

        if (
            (!is_string($precioBase) && !is_int($precioBase) && !is_float($precioBase)) ||
            !is_numeric($precioBase) ||
            !is_finite((float) $precioBase) ||
            (float) $precioBase < 0
        ) {
            $errores['precio_base'] = 'El precio base debe ser un número mayor o igual a cero.';
        }

        if ($errores) {
            throw new ValidacionException($errores);
        }
    }

    public static function validarIdServicio(mixed $idServicio): int {
        $idValidado = filter_var($idServicio, FILTER_VALIDATE_INT);

        if ($idValidado === false || $idValidado < 1) {
            throw new ValidacionException([
                'id_servicio' => 'El servicio seleccionado no es válido.'
            ]);
        }

        return $idValidado;
    }
}
