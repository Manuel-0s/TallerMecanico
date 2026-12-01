<?php
require_once __DIR__ . '/../models/servicio/servicios.class.php';
require_once __DIR__ . '/../validators/servicio.validator.php';
require_once __DIR__ . '/../exceptions/exeptions.php';
require_once __DIR__ . '/../../helpers/fileUploader.php';

class ServicioService {
    private string $rutaUploads;

    public function __construct(private Servicio $servicios) {
        $this->rutaUploads = __DIR__ . '/../../assets/images/uploads';
    }

    public function create(array $data): void {
        $data = $this->normalizarDatos($data);
        ServicioValidator::validar($data);

        $uploader = new fileUploader();
        $imagen = $uploader->cargarArchivo('imagen', $this->rutaUploads);
        $data['imagen'] = $imagen;

        try {
            $this->servicios->create($data);
        } catch (Throwable $e) {
            if ($imagen) {
                @unlink($this->rutaUploads . '/' . $imagen);
            }
            throw $e;
        }
    }

    public function update(mixed $idServicio, array $data): void {
        $idServicio = $this->validarExistencia($idServicio);
        $servicio = $this->servicios->getOne($idServicio);
        $data = $this->normalizarDatos($data);
        ServicioValidator::validar($data);

        $uploader = new fileUploader();
        $nuevaImagen = $uploader->cargarArchivo('imagen', $this->rutaUploads);
        $data['imagen'] = $nuevaImagen ?? $servicio['imagen'];

        try {
            $this->servicios->update($idServicio, $data);

            if ($nuevaImagen && !empty($servicio['imagen'])) {
                @unlink($this->rutaUploads . '/' . $servicio['imagen']);
            }
        } catch (Throwable $e) {
            if ($nuevaImagen) {
                @unlink($this->rutaUploads . '/' . $nuevaImagen);
            }
            throw $e;
        }
    }

    public function delete(mixed $idServicio): void {
        $idServicio = $this->validarExistencia($idServicio);
        $servicio = $this->servicios->getOne($idServicio);

        try {
            $this->servicios->delete($idServicio);
            if (!empty($servicio['imagen'])) {
                @unlink($this->rutaUploads . '/' . $servicio['imagen']);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23503' || $e->getCode() === '23000') {
                throw new ReglaException('No se puede eliminar: el servicio tiene registros relacionados.');
            }
            throw $e;
        }
    }

    public function validarExistencia(mixed $idServicio): int {
        $idServicio = ServicioValidator::validarIdServicio($idServicio);

        if (!$this->servicios->getOne($idServicio)) {
            throw new ReglaException('No se puede completar la operación: el servicio no existe.');
        }

        return $idServicio;
    }

    private function normalizarDatos(array $data): array {
        foreach (['servicio', 'descripcion'] as $campo) {
            if (isset($data[$campo]) && is_string($data[$campo])) {
                $data[$campo] = trim($data[$campo]);
            }
        }

        return $data;
    }
}
