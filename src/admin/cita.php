<?php 
    ob_start();
    require_once __DIR__ . '/models/cita/cita.class.php';
    require_once __DIR__ . '/models/vehiculo/vehiculo.class.php';
    require_once __DIR__ . '/models/auth/auth.class.php';
    require_once __DIR__ . '/models/servicio/servicios.class.php';
    require_once __DIR__ . '/services/cita.service.php';
    require_once __DIR__ . '/../helpers/pdf.php';

    $appAuth = new Auth();
    $appAuth -> verificarRol('Administrador');

    $app = new Cita();
    $appVehiculo = new Vehiculo();
    $appServicio = new Servicio();
    $citaService = new CitaService($app);
    
    $accion = $_GET['accion'] ?? 'read';
    $id = $_GET['id'] ?? null;

    include_once __DIR__ . '/../templates/admin/sidebar.html';

    switch ($accion) {
        case 'create':
            if(isset($_POST['enviar'])) {
                try {
                    $citaService->agendar($_POST['data'], $_POST['tipo_registro']);
                    $alerta = ['mensaje' => 'Cita registrada correctamente.', 'tipo' => 'success'];
                    $citas  = $app->getAll();
                    include_once __DIR__ . '/../templates/admin/cita/index.php';
                } catch (ReglaException $e) {
                    $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                    $datos  = $_POST['data'];
                    $datos['accion'] = 'create';
                    $servicios = $appServicio->getAll();
                    $vehiculos = $appVehiculo->getAllConCliente();
                    include_once __DIR__ . '/../templates/admin/cita/_form.php';
                }
            } else {
                $servicios = $appServicio->getAll();
                $vehiculos = $appVehiculo->getAllConCliente();
                $datos['accion'] = 'create';
                include_once __DIR__ . '/../templates/admin/cita/_form.php'; 
            }
            break;
        case 'update':
            if (isset($_POST['enviar'])) {
                $data = $_POST['data'] ?? [];
                try {
                    $citaService->actualizar($id, $data);
                    $alerta = ['mensaje' => 'Cita actualizada correctamente.', 'tipo' => 'success'];
                    $citas = $app->getAll();
                    include_once __DIR__ . '/../templates/admin/cita/index.php';
                } catch (ReglaException $e) {
                    $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                    $datos = $data;
                    $datos['id_cita'] = $id;
                    $idServicios = $data['id_servicio'] ?? $app->getServiciosByCita($id);
                    $datos['id_servicios'] = is_array($idServicios)
                        ? array_map('intval', $idServicios)
                        : $app->getServiciosByCita($id);
                    $datos['accion'] = 'update';
                    $servicios = $appServicio->getAll();
                    $vehiculos = $appVehiculo->getAllConCliente();
                    include_once __DIR__ . '/../templates/admin/cita/_form.php';
                }
            } else {
                $datos = $app -> getOne($id);
                $servicios = $appServicio->getAll();
                $vehiculos = $appVehiculo->getAllConCliente();
                $datos['id_servicios'] = $app->getServiciosByCita($id);
                $datos['accion'] = 'update';
                include_once __DIR__ . '/../templates/admin/cita/_form.php'; 
            }
            break;
        case 'delete':
            $afectados = $app->delete($id);
            $citas = $app->getAll();
            include_once __DIR__ . '/../templates/admin/cita/index.php';
            break;
        case 'success':
            try {
                $resultado = $citaService->generateOrder($id);
                $mensaje = $resultado['existente']
                    ? 'La cita ya tiene una orden de trabajo.'
                    : 'Orden de trabajo generada correctamente.';
                if (!empty($resultado['folio'])) {
                    $mensaje .= ' Folio: ' . $resultado['folio'] . '.';
                }
                if ($resultado['correo_enviado'] === false) {
                    $mensaje .= ' No se pudo enviar el correo al cliente.';
                }
                $alerta = [
                    'mensaje' => $mensaje,
                    'tipo' => $resultado['correo_enviado'] === false || $resultado['existente'] ? 'warning' : 'success',
                ];
                require_once __DIR__ . '/../templates/admin/cita/index.php';
            } catch (ReglaException $e) {
                $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                $citas = $app->getAll();
                include_once __DIR__ . '/../templates/admin/cita/index.php';
            }
            break;
        case 'read':
        default:
            $citas = $app->getAll();
            include_once __DIR__ . '/../templates/admin/cita/index.php';
            break;
    }
    require_once __DIR__ . '/../templates/admin/footer.html';
?>