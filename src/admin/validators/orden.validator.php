<?php
require_once __DIR__ . '/../exceptions/exeptions.php';

class OrdenValidator {
    private const ESTATUS = ['abierta', 'en_proceso', 'terminada', 'entregada', 'cancelada'];
    private const TIPOS = ['servicio', 'refaccion', 'mano_obra', 'otro'];

    public static function validarIdOrden(mixed $idOrden): int {
        $idValidado = filter_var($idOrden, FILTER_VALIDATE_INT);

        if ($idValidado === false || $idValidado < 1) {
            throw new ValidacionException([
                'id_orden' => 'La orden seleccionada no es válida.'
            ]);
        }

        return $idValidado;
    }

    public static function validar(array $data): array {
        $errores = [];
        $fechaIngreso = $data['fecha_ingreso'] ?? null;
        $fecha = is_string($fechaIngreso)
            ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fechaIngreso)
            : false;
        $erroresFecha = DateTimeImmutable::getLastErrors();

        if (
            !$fecha ||
            $fecha->format('Y-m-d\TH:i') !== $fechaIngreso ||
            ($erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))
        ) {
            $errores['fecha_ingreso'] = 'La fecha de ingreso no es válida.';
        }

        $kilometraje = $data['kilometraje'] ?? null;
        if ($kilometraje === '') {
            $kilometraje = null;
        }
        if (
            $kilometraje !== null &&
            (
                (!is_string($kilometraje) && !is_int($kilometraje)) ||
                !preg_match('/^\d+$/D', (string) $kilometraje) ||
                (float) $kilometraje > 2000000
            )
        ) {
            $errores['kilometraje'] = 'El kilometraje debe ser un número entero entre 0 y 2,000,000.';
        } else {
            $kilometraje = $kilometraje === null ? null : (int) $kilometraje;
        }

        $estatus = $data['estatus'] ?? null;
        if (!is_string($estatus) || !in_array($estatus, self::ESTATUS, true)) {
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
                if ($tipo === 'servicio' && !empty($concepto['id_servicio'])) {
                    $idServicio = filter_var(
                        $concepto['id_servicio'] ?? null,
                        FILTER_VALIDATE_INT
                    );
                    if ($idServicio === false || $idServicio < 1) {
                        $idServicio = null;
                        $errores["conceptos.$indice.id_servicio"] = 'Selecciona un servicio válido.';
                    }
                } elseif ($tipo === 'servicio') {
                    $errores["conceptos.$indice.id_servicio"] = 'El servicio debe pertenecer a la cita de esta orden.';
                }
                $cantidad = self::validarDecimal($concepto['cantidad'] ?? null, 6, true);
                $costoUnitario = self::validarDecimal($concepto['costo_unitario'] ?? null, 8, false);

                if (!is_string($nombre) || trim($nombre) === '' || strlen(trim($nombre)) > 200) {
                    $errores["conceptos.$indice.concepto"] = 'El concepto es obligatorio y no debe exceder 200 caracteres.';
                }
                if (!is_string($tipo) || !in_array($tipo, self::TIPOS, true)) {
                    $errores["conceptos.$indice.tipo"] = 'El tipo de concepto no es válido.';
                }
                if ($cantidad === null) {
                    $errores["conceptos.$indice.cantidad"] = 'La cantidad debe ser mayor que cero y tener hasta dos decimales.';
                }
                if ($costoUnitario === null) {
                    $errores["conceptos.$indice.costo_unitario"] = 'El costo unitario debe ser un número no negativo con hasta dos decimales.';
                }

                if (
                    is_string($nombre) && trim($nombre) !== '' && strlen(trim($nombre)) <= 200 &&
                    is_string($tipo) && in_array($tipo, self::TIPOS, true) &&
                    ($tipo !== 'servicio' || $idServicio !== null) &&
                    $cantidad !== null && $costoUnitario !== null
                ) {
                    $conceptosNormalizados[] = [
                        'concepto' => trim($nombre),
                        'tipo' => $tipo,
                        'id_servicio' => $idServicio,
                        'cantidad' => $cantidad,
                        'costo_unitario' => $costoUnitario,
                    ];
                }
            }
        }

        if ($errores) {
            throw new ValidacionException($errores);
        }

        return [
            'fecha_ingreso' => $fecha->format('Y-m-d H:i:s'),
            'kilometraje' => $kilometraje,
            'estatus' => $estatus,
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
