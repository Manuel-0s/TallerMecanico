<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../../models/cita/cita.class.php';
require_once '../../models/orden/orden.class.php';
require_once '../../models/vehiculo/vehiculo.class.php';
require_once '../../models/servicio/servicios.class.php';
require_once '../../services/cita.service.php';
require_once '../../services/orden.service.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!in_array('Administrador', $_SESSION['roles'] ?? [], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Sin permiso'], JSON_UNESCAPED_UNICODE);
    exit;
}

$app = new Cita();
$citaService = new CitaService($app);
$ordenService = new OrdenService(new Orden(), new Vehiculo(), new Servicio(), $app);
$accion = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$datos = [];
$eventos = [];

$colores = [
    'programada' => '#3788d8',
    'atendida'   => '#198754',
    'cancelada'  => '#dc3545',
];

switch ($accion) {
    case 'POST':
        if (isset($_POST['estatus'])) {
            try {
                if ($_POST['estatus'] === 'atendida') {
                    $resultado = $ordenService->generarDesdeCita(
                        $id,
                        $_SESSION['usuario']['id_empleado'] ?? null
                    );
                    echo json_encode([
                        'ok' => true,
                        'folio' => $resultado['folio'],
                        'existente' => $resultado['existente'],
                        'correo_enviado' => $resultado['correo_enviado'],
                    ], JSON_UNESCAPED_UNICODE);
                } elseif ($_POST['estatus'] === 'cancelada') {
                    $citaService->cancelar($id);
                    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
                } else {
                    throw new ValidacionException(['estatus' => 'El estatus solicitado no es válido.']);
                }
            } catch (ReglaException $e) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            }
            exit;
        }

        $data = $_POST['data'] ?? [];
        try {
            $citaService->actualizar($id, $data);
        } catch (ReglaException $e) {
            http_response_code(422);
            echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $datos = ['mensaje' => 'servicio actualizado correctamente'];
        $datos['registro'] = $app->getOne($id);
        break;
    case 'DELETE':
        break;
    case 'GET':    
    default:
        $datos = (isset($id) && is_numeric($id)) ? $app->getOne($id) : $app->getAll();
        foreach ($datos as $cita) {
            $servicios = $app->getServiciosDetalle($cita['id_cita']);

            $eventos [] = [
                'id' => $cita['id_cita'],
                'title' => $cita['nombre'] . ' ' . $cita['primer_apellido'] . ' ' . $cita['segundo_apellido'] . ' - ' . $cita['matricula'], 
                'start' => $cita['fecha'] . 'T' . $cita['hora'],
                'color' => $colores[$cita['estatus']] ?? '#6c757d',
                'extendedProps' => [
                    'estatus' => $cita['estatus'],
                    'telefono' => $cita['telefono'],
                    'correo' => $cita['correo'],
                    'marca' => $cita['marca'],
                    'modelo' => $cita['modelo'],
                    'anio' => $cita['anio'],
                    'servicios' => array_column($servicios, 'servicio'),
                ],
            ]; 
        }
        break;
}
echo json_encode($eventos, JSON_UNESCAPED_UNICODE);
?>