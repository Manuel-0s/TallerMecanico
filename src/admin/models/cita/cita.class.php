<?php
require_once __DIR__ . '/../genericCRUD.php';

Class Cita extends genericCRUD{
    protected $table = 'cita';
    protected $primaryKey = 'id_cita';
    protected $columns = [
        "fecha" => PDO::PARAM_STR, 
        "hora" => PDO::PARAM_STR,
        "estatus" => PDO::PARAM_STR,
        "observaciones" => PDO::PARAM_STR,
        "id_vehiculo" => PDO::PARAM_INT
        ];

    function getCitaEstatus(){
        $sql = "SELECT estatus, COUNT(*) AS total FROM {$this -> table} GROUP BY estatus";
        $stmt = $this -> db -> query($sql);
        $datos = $stmt -> fetchAll(PDO::FETCH_ASSOC);
        return $datos;
    }

    function getDetalle($id) {
        $sql = "SELECT c.*, v.matricula, v.marca, v.modelo, v.anio,
                    cl.nombre, cl.primer_apellido, cl.segundo_apellido,
                    cl.telefono, cl.correo
                FROM cita c
                    JOIN vehiculo v ON c.id_vehiculo = v.id_vehiculo
                    JOIN cliente cl ON v.id_cliente = cl.id_cliente
                WHERE c.id_cita = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    function getServiciosDetalle($id) {
        $sql = "SELECT s.servicio, s.descripcion, s.precio_base
                FROM cita_servicio cs
                    JOIN servicio s ON cs.id_servicio = s.id_servicio
                WHERE cs.id_cita = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function createExist($data) {
        $this->db->beginTransaction();

        try{
            $id_cita = parent::create($data)["id"];

            $sql = "INSERT INTO cita_servicio (id_cita, id_servicio) VALUES (:id_cita, :id_servicio)";
            $stmt = $this->db->prepare($sql);

            foreach ($data['id_servicio'] as $id_servicio) {
                $stmt->bindParam(':id_cita', $id_cita, PDO::PARAM_INT);
                $stmt->bindParam(':id_servicio', $id_servicio, PDO::PARAM_INT);
                $stmt->execute();
            }

            $this->db->commit();
        }catch(Exception $e){
            if($this->db->inTransaction()){
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    function createNew($data) {
        $this->db->beginTransaction();

        try{
            $stmt = $this->db->prepare(
                'SELECT id_vehiculo, id_cliente
                 FROM vehiculo
                 WHERE UPPER(matricula) = :matricula
                 FOR UPDATE'
            );
            $stmt->bindValue(':matricula', strtoupper($data['matricula']), PDO::PARAM_STR);
            $stmt->execute();
            $vehiculoExistente = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($vehiculoExistente) {
                $stmt = $this->db->prepare(
                    'UPDATE cliente
                     SET nombre = :nombre,
                         primer_apellido = :primer_apellido,
                         segundo_apellido = :segundo_apellido,
                         telefono = :telefono,
                         correo = :correo
                     WHERE id_cliente = :id_cliente'
                );
                $stmt->bindValue(':nombre', $data['nombre'], PDO::PARAM_STR);
                $stmt->bindValue(':primer_apellido', $data['primer_apellido'], PDO::PARAM_STR);
                $stmt->bindValue(':segundo_apellido', $data['segundo_apellido'], PDO::PARAM_STR);
                $stmt->bindValue(':telefono', $data['telefono'], PDO::PARAM_STR);
                $stmt->bindValue(':correo', $data['correo'], PDO::PARAM_STR);
                $stmt->bindValue(':id_cliente', (int) $vehiculoExistente['id_cliente'], PDO::PARAM_INT);
                $stmt->execute();
                $data['id_vehiculo'] = (int) $vehiculoExistente['id_vehiculo'];
            } else {
                $sql = "INSERT INTO cliente (nombre, primer_apellido, segundo_apellido, telefono, correo) 
                        VALUES (:nombre, :primer_apellido, :segundo_apellido, :telefono, :correo)";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':nombre', $data['nombre'], PDO::PARAM_STR);
                $stmt->bindValue(':primer_apellido', $data['primer_apellido'], PDO::PARAM_STR);
                $stmt->bindValue(':segundo_apellido', $data['segundo_apellido'], PDO::PARAM_STR);
                $stmt->bindValue(':telefono', $data['telefono'], PDO::PARAM_STR);
                $stmt->bindValue(':correo', $data['correo'], PDO::PARAM_STR);
                $stmt->execute();

                $idCliente = (int) $this->db->lastInsertId();

                $sql = "INSERT INTO vehiculo (matricula, marca, modelo, anio, id_cliente) 
                        VALUES (:matricula, :marca, :modelo, :anio, :id_cliente)";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':matricula', strtoupper($data['matricula']), PDO::PARAM_STR);
                $stmt->bindValue(':marca', $data['marca'], PDO::PARAM_STR);
                $stmt->bindValue(':modelo', $data['modelo'], PDO::PARAM_STR);
                $stmt->bindValue(':anio', $data['anio'], PDO::PARAM_STR);
                $stmt->bindValue(':id_cliente', $idCliente, PDO::PARAM_INT);
                $stmt->execute();

                $data['id_vehiculo'] = (int) $this->db->lastInsertId();
            }

            $id_cita = parent::create($data)["id"];

            $sql = "INSERT INTO cita_servicio (id_cita, id_servicio) VALUES (:id_cita, :id_servicio)";
            $stmt = $this->db->prepare($sql);

            foreach ($data['id_servicio'] as $id_servicio) {
                $stmt->bindParam(':id_cita', $id_cita, PDO::PARAM_INT);
                $stmt->bindParam(':id_servicio', $id_servicio, PDO::PARAM_INT);
                $stmt->execute();
            }

            $this->db->commit();
        }catch(Exception $e){
            if($this->db->inTransaction()){
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    function getServiciosByCita($id){
        $datos = [];
        if (is_numeric($id)){
            $sql = "SELECT cs.id_servicio FROM cita c
                    JOIN cita_servicio cs ON c.id_cita = cs.id_cita
                    WHERE c.id_cita = :id";
            $stmt = $this -> db -> prepare($sql);
            $stmt -> bindParam(":id", $id, PDO::PARAM_INT);
            $stmt -> execute();
            $datos = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        return $datos;
    }

    function getOne($id) {
        $sql = "SELECT c.*, v.matricula FROM cita c
                JOIN vehiculo v ON c.id_vehiculo = v.id_vehiculo
                WHERE c.id_cita = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    function getAll() {
        $sql = "SELECT
                    ct.id_cita,
                    ct.estatus,
                    ct.fecha,
                    ct.hora,
                    ct.observaciones,
                    c.*,
                    v.*
                FROM cita ct
                JOIN vehiculo v ON ct.id_vehiculo = v.id_vehiculo
                JOIN cliente c ON v.id_cliente = c.id_cliente";
            $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function update($id, $data) { 
        $this->db->beginTransaction();
        try {
            parent::update($id, $data);

            if (isset($data['id_servicio'])) {
                $sql = "DELETE FROM cita_servicio 
                        WHERE id_cita = :id_cita";
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':id_cita', $id, PDO::PARAM_INT);
                $stmt->execute();

                foreach ($data['id_servicio'] as $idRol) {
                    $sql = "INSERT INTO cita_servicio (id_cita, id_servicio) 
                            VALUES (:id_cita, :id_servicio)";
                    $stmt = $this->db->prepare($sql);
                    $stmt->bindParam(':id_cita', $id, PDO::PARAM_INT);
                    $stmt->bindParam(':id_servicio', $idRol, PDO::PARAM_INT);
                    $stmt->execute();
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    function cancelarProgramada(int $id): bool {
        $sql = "UPDATE cita
                SET estatus = 'cancelada'
                WHERE id_cita = :id AND estatus = 'programada'";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    function existeCita($id) {
        $sql = "SELECT COUNT(*) FROM cita WHERE id_cita = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    function existeCitaActivaEnHorario(string $fecha, string $hora, ?int $idExcluir = null): bool {
        $sql = "SELECT 1
                FROM cita
                WHERE fecha = :fecha
                    AND hora = :hora
                    AND estatus <> 'cancelada'
                    " . ($idExcluir === null ? '' : 'AND id_cita <> :id_excluir') . "
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':fecha', $fecha, PDO::PARAM_STR);
        $stmt->bindValue(':hora', $hora, PDO::PARAM_STR);
        if ($idExcluir !== null) {
            $stmt->bindValue(':id_excluir', $idExcluir, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }
}
?>