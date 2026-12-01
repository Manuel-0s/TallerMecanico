<?php
require_once __DIR__ . '/../genericCRUD.php';
require_once __DIR__ . '/../../exceptions/exeptions.php';

class Orden extends GenericCRUD {
    protected $table = "orden_servicio";
    protected $primaryKey = "id_orden";
    protected $columns = [
        "fecha_ingreso" => PDO::PARAM_STR,
        "fecha_cierre" => PDO::PARAM_STR,
        "folio" => PDO::PARAM_STR,
        "kilometraje" => PDO::PARAM_STR,
        "estatus" => PDO::PARAM_STR,
        "id_vehiculo" => PDO::PARAM_INT,
        "id_cita" => PDO::PARAM_INT,
        "id_empleado" => PDO::PARAM_INT
    ];

    function getAll() {
        $sql = "SELECT
                    o.*,
                    v.matricula,
                    v.marca,
                    v.modelo,
                    c.nombre AS cliente_nombre,
                    c.primer_apellido AS cliente_primer_apellido,
                    c.segundo_apellido AS cliente_segundo_apellido
                FROM orden_servicio o
                JOIN vehiculo v ON o.id_vehiculo = v.id_vehiculo
                JOIN cliente c ON v.id_cliente = c.id_cliente
                ORDER BY o.fecha_ingreso DESC NULLS LAST, o.id_orden DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function getDatosClienteOrden(int $idOrden) {
        $sql = "SELECT
                    c.nombre,
                    c.primer_apellido,
                    c.segundo_apellido,
                    c.correo,
                    v.matricula,
                    v.marca,
                    v.modelo,
                    v.anio
                FROM orden_servicio o
                JOIN vehiculo v ON v.id_vehiculo = o.id_vehiculo
                JOIN cliente c ON c.id_cliente = v.id_cliente
                WHERE o.id_orden = :id_orden";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    function getSeguimientoPorFolio(string $folio) {
        $sql = "SELECT
                    o.id_orden,
                    o.folio,
                    o.fecha_ingreso,
                    o.fecha_cierre,
                    o.kilometraje,
                    o.estatus,
                    v.matricula,
                    v.marca,
                    v.modelo,
                    v.anio
                FROM orden_servicio o
                JOIN vehiculo v ON v.id_vehiculo = o.id_vehiculo
                WHERE UPPER(o.folio) = UPPER(:folio)
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':folio', $folio, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    function getDetalles($idOrden) {
        if (!is_numeric($idOrden)) {
            return [];
        }

        $sql = "SELECT concepto, tipo, id_servicio, cantidad, costo_unitario
                FROM detalle_orden
                WHERE id_orden = :id_orden
                ORDER BY id_detalle_orden";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id_orden', (int) $idOrden, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function getCatalogos(): array {
        return [
            'estatuses' => $this->getValoresEnum('estatus_orden'),
            'tipos' => $this->getValoresEnum('tipo_cargo'),
        ];
    }

    function getServiciosCatalogo(): array {
        $stmt = $this->db->prepare(
            'SELECT id_servicio, servicio, precio_base FROM servicio ORDER BY servicio'
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function getVehiculos(): array {
        $stmt = $this->db->prepare(
            'SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo,
                    c.nombre AS cliente_nombre, c.primer_apellido, c.segundo_apellido
             FROM vehiculo v
             JOIN cliente c ON c.id_cliente = v.id_cliente
             ORDER BY v.matricula'
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function generarDesdeCita(int $idCita, int $idEmpleado): array {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT id_vehiculo, estatus
                 FROM cita
                 WHERE id_cita = :id_cita
                 FOR UPDATE'
            );
            $stmt->bindValue(':id_cita', $idCita, PDO::PARAM_INT);
            $stmt->execute();
            $cita = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cita) {
                throw new ReglaException('La cita seleccionada no existe.');
            }
            if ($cita['estatus'] === 'cancelada') {
                throw new ReglaException('No se puede generar una orden para una cita cancelada.');
            }

            $stmt = $this->db->prepare(
                'SELECT id_orden FROM orden_servicio WHERE id_cita = :id_cita'
            );
            $stmt->bindValue(':id_cita', $idCita, PDO::PARAM_INT);
            $stmt->execute();
            $idExistente = $stmt->fetchColumn();
            if ($idExistente !== false) {
                $stmt = $this->db->prepare(
                    "UPDATE cita SET estatus = 'atendida' WHERE id_cita = :id_cita"
                );
                $stmt->bindValue(':id_cita', $idCita, PDO::PARAM_INT);
                $stmt->execute();
                if ($ownsTransaction) {
                    $this->db->commit();
                }
                return ['id_orden' => (int) $idExistente, 'existente' => true];
            }

            $stmt = $this->db->prepare(
                "INSERT INTO orden_servicio
                    (fecha_ingreso, kilometraje, id_vehiculo, id_cita, id_empleado)
                 VALUES (CURRENT_TIMESTAMP, NULL, :id_vehiculo, :id_cita, :id_empleado)
                 RETURNING id_orden"
            );
            $stmt->bindValue(':id_vehiculo', (int) $cita['id_vehiculo'], PDO::PARAM_INT);
            $stmt->bindValue(':id_cita', $idCita, PDO::PARAM_INT);
            $stmt->bindValue(':id_empleado', $idEmpleado, PDO::PARAM_INT);
            $stmt->execute();
            $idOrden = (int) $stmt->fetchColumn();

            $stmt = $this->db->prepare(
                "INSERT INTO detalle_orden
                    (concepto, tipo, cantidad, costo_unitario, id_orden, id_servicio)
                 SELECT LEFT(s.servicio, 200), 'servicio', 1, s.precio_base, :id_orden, s.id_servicio
                 FROM cita_servicio cs
                 JOIN servicio s ON s.id_servicio = cs.id_servicio
                 WHERE cs.id_cita = :id_cita"
            );
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->bindValue(':id_cita', $idCita, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = $this->db->prepare(
                "UPDATE cita SET estatus = 'atendida' WHERE id_cita = :id_cita"
            );
            $stmt->bindValue(':id_cita', $idCita, PDO::PARAM_INT);
            $stmt->execute();

            if ($ownsTransaction) {
                $this->db->commit();
            }
            return ['id_orden' => $idOrden, 'existente' => false];
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    function create($data): int {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO orden_servicio
                    (fecha_cierre, kilometraje, estatus, id_vehiculo, id_cita, id_empleado)
                 VALUES (:fecha_cierre, :kilometraje, :estatus, :id_vehiculo, NULL, :id_empleado)
                 RETURNING id_orden'
            );
            $stmt->bindValue(':fecha_cierre', $data['fecha_cierre'], $data['fecha_cierre'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':kilometraje', $data['kilometraje'], $data['kilometraje'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':estatus', $data['estatus'], PDO::PARAM_STR);
            $stmt->bindValue(':id_vehiculo', $data['id_vehiculo'], PDO::PARAM_INT);
            $stmt->bindValue(':id_empleado', $data['id_empleado'], PDO::PARAM_INT);
            $stmt->execute();
            $idOrden = (int) $stmt->fetchColumn();

            $this->reemplazarDetalles($idOrden, $data['conceptos']);
            if ($ownsTransaction) {
                $this->db->commit();
            }
            return $idOrden;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    function update($id, $data): int {
        $idOrden = (int) $id;
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT id_orden, estatus FROM orden_servicio WHERE id_orden = :id_orden FOR UPDATE'
            );
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->execute();
            $orden = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orden) {
                throw new ReglaException('La orden seleccionada no existe.');
            }
            // Recheck under the row lock so a concurrent completion cannot be overwritten.
            if (in_array($orden['estatus'], ['terminada', 'entregada'], true)) {
                throw new ReglaException('No se puede modificar una orden cerrada.');
            }

            $stmt = $this->db->prepare(
                "UPDATE orden_servicio
                 SET fecha_ingreso = :fecha_ingreso,
                     kilometraje = :kilometraje,
                     estatus = :estatus,
                     id_vehiculo = :id_vehiculo,
                     fecha_cierre = CASE
                         WHEN :estatus_cierre IN ('terminada', 'entregada') AND fecha_cierre IS NULL
                         THEN CURRENT_TIMESTAMP
                         ELSE fecha_cierre
                     END
                 WHERE id_orden = :id_orden"
            );
            $stmt->bindValue(':fecha_ingreso', $data['fecha_ingreso'], PDO::PARAM_STR);
            $stmt->bindValue(':kilometraje', $data['kilometraje'], $data['kilometraje'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':estatus', $data['estatus'], PDO::PARAM_STR);
            $stmt->bindValue(':estatus_cierre', $data['estatus'], PDO::PARAM_STR);
            $stmt->bindValue(':id_vehiculo', $data['id_vehiculo'], PDO::PARAM_INT);
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->execute();

            $this->reemplazarDetalles($idOrden, $data['conceptos']);
            if ($ownsTransaction) {
                $this->db->commit();
            }
            return $stmt->rowCount();
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    function terminar(int $idOrden): void {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT estatus FROM orden_servicio WHERE id_orden = :id_orden FOR UPDATE'
            );
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->execute();
            $estatus = $stmt->fetchColumn();

            if ($estatus === false) {
                throw new ReglaException('La orden seleccionada no existe.');
            }
            if (in_array($estatus, ['terminada', 'entregada'], true)) {
                throw new ReglaException('La orden ya está cerrada.');
            }

            $stmt = $this->db->prepare(
                "UPDATE orden_servicio
                 SET estatus = 'terminada',
                     fecha_cierre = COALESCE(fecha_cierre, CURRENT_TIMESTAMP)
                 WHERE id_orden = :id_orden"
            );
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->execute();

            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function reemplazarDetalles(int $idOrden, array $conceptos): void {
        $stmt = $this->db->prepare('DELETE FROM detalle_orden WHERE id_orden = :id_orden');
        $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
        $stmt->execute();

        $stmt = $this->db->prepare(
            'INSERT INTO detalle_orden
                (concepto, tipo, cantidad, costo_unitario, id_orden, id_servicio)
             VALUES (:concepto, :tipo, :cantidad, :costo_unitario, :id_orden, :id_servicio)'
        );
        foreach ($conceptos as $concepto) {
            $stmt->bindValue(':concepto', $concepto['concepto'], PDO::PARAM_STR);
            $stmt->bindValue(':tipo', $concepto['tipo'], PDO::PARAM_STR);
            $stmt->bindValue(':cantidad', $concepto['cantidad'], PDO::PARAM_STR);
            $stmt->bindValue(':costo_unitario', $concepto['costo_unitario'], PDO::PARAM_STR);
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->bindValue(':id_servicio', $concepto['id_servicio'], $concepto['id_servicio'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    private function getValoresEnum(string $nombre): array {
        if (!in_array($nombre, ['estatus_orden', 'tipo_cargo'], true)) {
            throw new InvalidArgumentException('Tipo enum no permitido.');
        }

        $stmt = $this->db->prepare(
            'SELECT e.enumlabel
             FROM pg_type t
             JOIN pg_namespace n ON n.oid = t.typnamespace
             JOIN pg_enum e ON e.enumtypid = t.oid
             WHERE t.typname = :nombre
               AND n.nspname = current_schema()
             ORDER BY e.enumsortorder'
        );
        $stmt->bindValue(':nombre', $nombre, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}