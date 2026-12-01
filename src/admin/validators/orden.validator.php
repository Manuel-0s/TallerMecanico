<?php
require_once __DIR__ . '/../exceptions/exeptions.php';

class OrdenValidator {
    public const ESTATUS_INICIAL = 'abierta';

    public static function validarIdOrden(mixed $idOrden): int {
        $idValidado = filter_var($idOrden, FILTER_VALIDATE_INT);
        if ($idValidado === false || $idValidado < 1) {
            throw new ValidacionException(['id_orden' => 'La orden seleccionada no es válida.']);
        }
        return $idValidado;
    }

    public static function validarIdCita(mixed $idCita): int {
        $idValidado = filter_var($idCita, FILTER_VALIDATE_INT);
        if ($idValidado === false || $idValidado < 1) {
            throw new ValidacionException(['id_cita' => 'La cita seleccionada no es válida.']);
        }
        return $idValidado;
    }

    public static function validarIdEmpleado(mixed $idEmpleado): int {
        $idValidado = filter_var($idEmpleado, FILTER_VALIDATE_INT);
        if ($idValidado === false || $idValidado < 1) {
            throw new ValidacionException(['id_empleado' => 'El empleado de la sesión no es válido.']);
        }
        return $idValidado;
    }

    public static function validar(array $data, array $catalogos, bool $requiereFechaIngreso = true): array {
        $errores = [];
        $fecha = null;
        if ($requiereFechaIngreso) {
            $fechaIngreso = $data['fecha_ingreso'] ?? null;
            $fecha = is_string($fechaIngreso)
                ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fechaIngreso)
                : false;
            $erroresFecha = DateTimeImmutable::getLastErrors();
            if (
                !$fecha ||
                $fecha->format('Y-m-d\TH:i') !== $fechaIngreso ||
                ($erroresFecha !== false && ($erroresFecha['warning_count'] || $erroresFecha['error_count']))
            ) {
                $errores['fecha_ingreso'] = 'La fecha de ingreso no es válida.';
            }
        }

        $idVehiculo = filter_var($data['id_vehiculo'] ?? null, FILTER_VALIDATE_INT);
        if ($idVehiculo === false || $idVehiculo < 1) {
            $errores['id_vehiculo'] = 'Selecciona un vehículo válido.';
        }

        $kilometrajeOriginal = $data['kilometraje'] ?? null;
        $kilometraje = null;
        if ($kilometrajeOriginal !== null && $kilometrajeOriginal !== '') {
            if (
                (!is_string($kilometrajeOriginal) && !is_int($kilometrajeOriginal)) ||
                !preg_match('/^\d+$/D', (string) $kilometrajeOriginal) ||
                (float) $kilometrajeOriginal > 2147483647
            ) {
                $errores['kilometraje'] = 'El kilometraje debe ser un entero igual o mayor que cero.';
            } else {
                $kilometraje = (int) $kilometrajeOriginal;
            }
        }

        $estatus = $data['estatus'] ?? null;
        if (!is_string($estatus) || !in_array($estatus, $catalogos['estatuses'] ?? [], true)) {
            $errores['estatus'] = 'El estatus de la orden no es válido.';
        }

        $conceptos = $data['conceptos'] ?? null;
        $conceptosNormalizados = [];
        if (!is_array($conceptos) || $conceptos === []) {
            $errores['conceptos'] = 'Agrega al menos un concepto a la orden.';
        } else {
            foreach ($conceptos as $indice => $concepto) {
                if (!is_array($concepto)) {
                    $errores["conceptos.$indice"] = 'Uno de los conceptos no es válido.';
                    continue;
                }

                $nombre = $concepto['concepto'] ?? null;
                $tipo = $concepto['tipo'] ?? null;
                $idServicio = null;
                $idServicioOriginal = $concepto['id_servicio'] ?? null;
                if ($idServicioOriginal !== null && $idServicioOriginal !== '') {
                    $idServicio = filter_var($idServicioOriginal, FILTER_VALIDATE_INT);
                    if ($idServicio === false || $idServicio < 1) {
                        $errores["conceptos.$indice.id_servicio"] = 'El servicio relacionado no es válido.';
                        $idServicio = null;
                    }
                }

                $cantidad = self::validarDecimal($concepto['cantidad'] ?? null, 6, true);
                $costoUnitario = self::validarDecimal($concepto['costo_unitario'] ?? null, 8, false);

                if (!is_string($nombre) || trim($nombre) === '' || mb_strlen(trim($nombre)) > 200) {
                    $errores["conceptos.$indice.concepto"] = 'El concepto es obligatorio y no debe exceder 200 caracteres.';
                }
                if (!is_string($tipo) || !in_array($tipo, $catalogos['tipos'] ?? [], true)) {
                    $errores["conceptos.$indice.tipo"] = 'El tipo de concepto no es válido.';
                }
                if ($tipo === 'servicio' && $idServicio === null) {
                    $errores["conceptos.$indice.id_servicio"] = 'Relaciona el concepto con un servicio del catálogo.';
                }
                if ($cantidad === null) {
                    $errores["conceptos.$indice.cantidad"] = 'La cantidad debe ser mayor que cero y no exceder 999999.99.';
                }
                if ($costoUnitario === null) {
                    $errores["conceptos.$indice.costo_unitario"] = 'El precio debe ser igual o mayor que cero y no exceder 99999999.99.';
                }

                if (
                    is_string($nombre) && trim($nombre) !== '' && mb_strlen(trim($nombre)) <= 200 &&
                    is_string($tipo) && in_array($tipo, $catalogos['tipos'] ?? [], true) &&
                    !($tipo === 'servicio' && $idServicio === null) &&
                    $cantidad !== null && $costoUnitario !== null
                ) {
                    $conceptosNormalizados[] = [
                        'concepto' => trim($nombre),
                        'tipo' => $tipo,
                        'cantidad' => $cantidad,
                        'costo_unitario' => $costoUnitario,
                        'id_servicio' => $idServicio,
                    ];
                }
            }
        }

        if ($errores) {
            throw new ValidacionException($errores);
        }

        return [
            'fecha_ingreso' => $fecha instanceof DateTimeImmutable
                ? $fecha->format('Y-m-d H:i:s')
                : null,
            'kilometraje' => $kilometraje,
            'estatus' => $estatus,
            'id_vehiculo' => $idVehiculo,
            'conceptos' => $conceptosNormalizados,
        ];
    }

    private static function validarDecimal(mixed $valor, int $maxDigitosEnteros, bool $mayorACero): ?string {
        if (
            (!is_string($valor) && !is_int($valor) && !is_float($valor)) ||
            !preg_match('/^\d+(?:\.\d{1,2})?$/D', (string) $valor)
        ) {
            return null;
        }

        [$entero, $decimal] = array_pad(explode('.', (string) $valor, 2), 2, '');
        $entero = ltrim($entero, '0');
        $entero = $entero === '' ? '0' : $entero;
        if (strlen($entero) > $maxDigitosEnteros) {
            return null;
        }

        $normalizado = $entero . '.' . str_pad($decimal, 2, '0');
        if ($mayorACero && $normalizado === '0.00') {
            return null;
        }
        return $normalizado;
    }
}
