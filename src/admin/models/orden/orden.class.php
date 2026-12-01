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
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

    function getServiciosCita($idOrden) {
        $sql = "SELECT s.id_servicio, s.servicio, s.precio_base
                FROM orden_servicio o
                JOIN cita_servicio cs ON cs.id_cita = o.id_cita
                JOIN servicio s ON s.id_servicio = cs.id_servicio
                WHERE o.id_orden = :id_orden
                ORDER BY cs.id_servicio";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id_orden', (int) $idOrden, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function actualizarConDetalles(int $idOrden, array $data): void {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT id_orden FROM orden_servicio WHERE id_orden = :id_orden FOR UPDATE'
            );
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetchColumn()) {
                throw new ReglaException('No se puede completar la operación: la orden no existe.');
            }

            $stmt = $this->db->prepare(
                'UPDATE orden_servicio
                 SET fecha_ingreso = :fecha_ingreso, kilometraje = :kilometraje, estatus = :estatus
                 WHERE id_orden = :id_orden'
            );
            $stmt->bindValue(':fecha_ingreso', $data['fecha_ingreso'], PDO::PARAM_STR);
            $stmt->bindValue(
                ':kilometraje',
                $data['kilometraje'],
                $data['kilometraje'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT
            );
            $stmt->bindValue(':estatus', $data['estatus'], PDO::PARAM_STR);
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = $this->db->prepare('DELETE FROM detalle_orden WHERE id_orden = :id_orden');
            $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
            $stmt->execute();

            $stmt = $this->db->prepare(
                'INSERT INTO detalle_orden (concepto, tipo, id_servicio, cantidad, costo_unitario, id_orden)
                 VALUES (:concepto, :tipo, :id_servicio, :cantidad, :costo_unitario, :id_orden)'
            );
            foreach ($data['conceptos'] as $concepto) {
                $stmt->bindValue(':concepto', $concepto['concepto'], PDO::PARAM_STR);
                $stmt->bindValue(':tipo', $concepto['tipo'], PDO::PARAM_STR);
                $stmt->bindValue(
                    ':id_servicio',
                    $concepto['id_servicio'],
                    $concepto['id_servicio'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT
                );
                $stmt->bindValue(':cantidad', $concepto['cantidad'], PDO::PARAM_STR);
                $stmt->bindValue(':costo_unitario', $concepto['costo_unitario'], PDO::PARAM_STR);
                $stmt->bindValue(':id_orden', $idOrden, PDO::PARAM_INT);
                $stmt->execute();
            }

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
}