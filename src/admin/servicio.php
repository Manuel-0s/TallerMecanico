<?php 
    include_once __DIR__ . '/models/servicio/servicios.class.php';
    include_once __DIR__ . '/models/auth/auth.class.php';
    require_once __DIR__ . '/services/servicio.service.php';
    require_once __DIR__ . '/exceptions/exeptions.php';

    $appAuth = new Auth();
    $appAuth -> verificarRol('Empleado');
    $appAuth->verificarPermiso('servicio.ver');

    $app = new Servicio();
    $servicioService = new ServicioService($app);
    $accion = $_GET['accion'] ?? 'read';    
    $id = $_GET['id'] ?? null;

    include_once __DIR__ . '/../templates/admin/sidebar.html';

    switch ($accion) {
        case 'create':
            $appAuth -> verificarPermiso('servicio.crear');
            if(isset($_POST['enviar'])) {
                $data = $_POST['data'] ?? [];
                try {
                    $servicioService->create($data);
                    $alerta = ['mensaje' => 'Servicio registrado correctamente.', 'tipo' => 'success'];
                    $servicios = $app->getAll();
                    include_once __DIR__ . '/../templates/admin/servicio/index.php';
                } catch (ReglaException $e) {
                    $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                    $datos = $data;
                    $datos['accion'] = 'create';
                    include_once __DIR__ . '/../templates/admin/servicio/_form.php';
                }
            } else {
                $datos['accion'] = 'create';
                include_once __DIR__ . '/../templates/admin/servicio/_form.php';
            }
            break;
        case 'update':
            $appAuth -> verificarPermiso('servicio.editar');
            if (isset($_POST['enviar'])) {
                $data = $_POST['data'] ?? [];
                $id = $_POST['id'] ?? $_GET['id'] ?? null;
                try {
                    $servicioService->update($id, $data);
                    $alerta = ['mensaje' => 'Servicio actualizado correctamente.', 'tipo' => 'success'];
                    $servicios = $app->getAll();
                    include_once __DIR__ . '/../templates/admin/servicio/index.php';
                } catch (ReglaException $e) {
                    $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                    $datos = $data;
                    $servicio = $app->getOne($id);
                    $datos['imagen'] = $datos['imagen'] ?? ($servicio['imagen'] ?? null);
                    $datos['id'] = $id;
                    $datos['accion'] = 'update';
                    include_once __DIR__ . '/../templates/admin/servicio/_form.php';
                }
            } else {
                try {
                    $servicioService->validarExistencia($id);
                    $datos = $app->getOne($id);
                    $datos['accion'] = 'update';
                    include_once __DIR__ . '/../templates/admin/servicio/_form.php';
                } catch (ReglaException $e) {
                    $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                    $servicios = $app->getAll();
                    include_once __DIR__ . '/../templates/admin/servicio/index.php';
                }
            }
            break;
        case 'delete':
            //$appAuth->verificarPermiso('servicios.eliminar');
            try {
                $servicioService->delete($id);
                $alerta = ['mensaje' => 'Servicio eliminado correctamente.', 'tipo' => 'success'];
            } catch (ReglaException $e) {
                $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
            }
            $servicios = $app->getAll();
            include_once __DIR__ . '/../templates/admin/servicio/index.php';
            break;
        case 'read':
        default:
            $servicios = $app->getAll();
            include_once __DIR__ . '/../templates/admin/servicio/index.php';
            break;
           
    }
    include_once __DIR__ . '/../templates/admin/footer.html';
?>