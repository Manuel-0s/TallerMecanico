<?php 
    require_once __DIR__ . '/models/auth/auth.class.php';
    require_once __DIR__ . '/models/orden/orden.class.php';
    require_once __DIR__ . '/models/servicio/servicios.class.php';
    require_once __DIR__ . '/services/orden.service.php';

    $appAuth = new Auth();
    $appAuth -> verificarRol('Administrador');

    $app = new Orden();
    $appServicio = new Servicio();
    $ordenService = new OrdenService($app, $appServicio);
    
    $accion = $_GET['accion'] ?? 'read';
    $id = $_GET['id'] ?? null;

    include_once __DIR__ . '/../templates/admin/sidebar.html';

    switch ($accion) {
        case 'update':
            if (isset($_POST['enviar'])) {
                $data = $_POST['data'] ?? [];
                if (!is_array($data)) {
                    $data = [];
                }

                $ordenOriginal = $app->getOne($id);
                try {
                    $ordenService->actualizar($id, $data);
                    $alerta = ['mensaje' => 'Orden y conceptos actualizados correctamente.', 'tipo' => 'success'];
                    $ordens = $app->getAll();
                    include_once __DIR__ . '/../templates/admin/orden/index.php';
                } catch (ReglaException $e) {
                    $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                    if ($ordenOriginal) {
                        $datos = array_merge($ordenOriginal, $data);
                        $datos['conceptos'] = $data['conceptos'] ?? [];
                        $datos['accion'] = 'update';
                        $datos['id_orden'] = $id;
                        $servicios = $appServicio->getAll();
                        include_once __DIR__ . '/../templates/admin/orden/_form.php';
                    } else {
                        $ordens = $app->getAll();
                        include_once __DIR__ . '/../templates/admin/orden/index.php';
                    }
                }
            } else {
                $datos = $app->getOne($id);
                if ($datos) {
                    $datos['conceptos'] = $app->getDetalles($id);
                    $datos['accion'] = 'update';
                    $servicios = $appServicio->getAll();
                    include_once __DIR__ . '/../templates/admin/orden/_form.php';
                } else {
                    $alerta = ['mensaje' => 'La orden seleccionada no existe.', 'tipo' => 'error'];
                    $ordens = $app->getAll();
                    include_once __DIR__ . '/../templates/admin/orden/index.php';
                }
            }
            break;
        case 'details':
            $datos = $app->getOne($id);
            if ($datos) {
                $datos['conceptos'] = $app->getDetalles($id);
                $datos['accion'] = 'update';
                $servicios = $appServicio->getAll();
                include_once __DIR__ . '/../templates/admin/orden/_form.php';
            } else {
                $alerta = ['mensaje' => 'La orden seleccionada no existe.', 'tipo' => 'error'];
                $ordens = $app->getAll();
                include_once __DIR__ . '/../templates/admin/orden/index.php';
            }
            break;
        case 'read':
        default:
            $ordens = $app->getAll();
            include_once __DIR__ . '/../templates/admin/orden/index.php';
            break;
    }
    require_once __DIR__ . '/../templates/admin/footer.html';
?>