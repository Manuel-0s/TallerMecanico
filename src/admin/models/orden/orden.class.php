<?php
require_once __DIR__ . '/../genericCRUD.php';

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
}