<?php
ob_start();
require_once __DIR__ . '/models/auth/auth.class.php';
require_once __DIR__ . '/models/orden/orden.class.php';
require_once __DIR__ . '/models/vehiculo/vehiculo.class.php';
require_once __DIR__ . '/models/servicio/servicios.class.php';
require_once __DIR__ . '/services/orden.service.php';

$appAuth = new Auth();
$appAuth->verificarRol('Empleado');

$app = new Orden();
$ordenService = new OrdenService($app, new Vehiculo(), new Servicio());
$accion = $_GET['accion'] ?? 'read';
$id = $_GET['id'] ?? null;
$idEmpleado = $_SESSION['usuario']['id_empleado'] ?? null;
$alerta = $_SESSION['alerta'] ?? null;
unset($_SESSION['alerta']);
$plantilla = null;

$cargarCatalogosFormulario = static function () use ($ordenService): array {
    return [
        'catalogos' => $ordenService->obtenerCatalogos(),
        'servicios' => $ordenService->obtenerServicios(),
        'vehiculos' => $ordenService->obtenerVehiculos(),
    ];
};

switch ($accion) {
    case 'generar':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id_cita'])) {
            $_SESSION['alerta'] = ['mensaje' => 'La generación de órdenes requiere una solicitud POST válida.', 'tipo' => 'error'];
            header('Location: orden.php');
            exit;
        }

        try {
            $resultado = $ordenService->generarDesdeCita($_POST['id_cita'], $idEmpleado);
            $mensaje = $resultado['existente']
                ? 'La cita ya tiene una orden.'
                : 'La orden se generó correctamente desde la cita.';
            if (!empty($resultado['folio'])) {
                $mensaje .= ' Folio: ' . $resultado['folio'] . '.';
            }
            if ($resultado['correo_enviado'] === false) {
                $mensaje .= ' No se pudo enviar el correo al cliente.';
            }
            $_SESSION['alerta'] = [
                'mensaje' => $mensaje,
                'tipo' => $resultado['correo_enviado'] === false || $resultado['existente'] ? 'warning' : 'success',
            ];
            header('Location: orden.php?accion=ver&id=' . $resultado['id_orden']);
            exit;
        } catch (ReglaException $e) {
            $_SESSION['alerta'] = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
            header('Location: orden.php');
            exit;
        }

    case 'terminar':
        try {
            $resultado = $ordenService->terminar($id);
            $mensaje = 'La reparación se marcó como terminada.';
            if (!$resultado['correo_enviado']) {
                $mensaje .= ' No se pudo enviar el aviso al cliente.';
            }
            $_SESSION['alerta'] = [
                'mensaje' => $mensaje,
                'tipo' => $resultado['correo_enviado'] ? 'success' : 'warning',
            ];
            header('Location: orden.php?accion=ver&id=' . $resultado['id_orden']);
            exit;
        } catch (ReglaException $e) {
            $_SESSION['alerta'] = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
            header('Location: orden.php');
            exit;
        }

    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar'])) {
            $data = is_array($_POST['data'] ?? null) ? $_POST['data'] : [];
            try {
                $idOrden = $ordenService->create($data, $idEmpleado);
                $_SESSION['alerta'] = ['mensaje' => 'La orden se registró correctamente.', 'tipo' => 'success'];
                header('Location: orden.php?accion=ver&id=' . $idOrden);
                exit;
            } catch (ReglaException $e) {
                $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                $datos = $data;
                $datos['accion'] = 'create';
            }
        } else {
            $datos = [
                'accion' => 'create',
                'estatus' => OrdenValidator::ESTATUS_INICIAL,
                'conceptos' => [],
            ];
        }
        $contexto = $cargarCatalogosFormulario();
        extract($contexto, EXTR_OVERWRITE);
        $plantilla = __DIR__ . '/../templates/admin/orden/_form.php';
        break;

    case 'update':
        $ordenOriginal = $app->getOne($id);
        if (!$ordenOriginal) {
            $alerta = ['mensaje' => 'La orden seleccionada no existe.', 'tipo' => 'error'];
            $ordens = $app->getAll();
            $plantilla = __DIR__ . '/../templates/admin/orden/index.php';
            break;
        }
        try {
            $ordenService->validarEditable($ordenOriginal);
        } catch (ReglaException $e) {
            $_SESSION['alerta'] = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
            header('Location: orden.php?accion=ver&id=' . (int) $ordenOriginal['id_orden']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar'])) {
            $data = is_array($_POST['data'] ?? null) ? $_POST['data'] : [];
            try {
                $ordenService->update($id, $data);
                $_SESSION['alerta'] = ['mensaje' => 'La orden se actualizó correctamente.', 'tipo' => 'success'];
                header('Location: orden.php?accion=ver&id=' . (int) $id);
                exit;
            } catch (ReglaException $e) {
                $alerta = ['mensaje' => $e->getMessage(), 'tipo' => 'error'];
                $datos = array_merge($ordenOriginal, $data);
                $datos['conceptos'] = $data['conceptos'] ?? [];
                if ($ordenOriginal['id_cita'] !== null) {
                    $datos['id_vehiculo'] = $ordenOriginal['id_vehiculo'];
                }
            }
        } else {
            $datos = $ordenOriginal;
            $datos['conceptos'] = $app->getDetalles($id);
        }

        $datos['accion'] = 'update';
        $datos['id_orden'] = (int) $id;
        if ($datos['id_cita'] !== null) {
            foreach ($ordenService->obtenerVehiculos() as $vehiculo) {
                if ((int) $vehiculo['id_vehiculo'] === (int) $datos['id_vehiculo']) {
                    $datos['vehiculo_texto'] = trim(
                        $vehiculo['matricula'] . ' · ' . $vehiculo['marca'] . ' ' . $vehiculo['modelo']
                    );
                    break;
                }
            }
        }
        $contexto = $cargarCatalogosFormulario();
        extract($contexto, EXTR_OVERWRITE);
        $plantilla = __DIR__ . '/../templates/admin/orden/_form.php';
        break;

    case 'ver':
        $datos = $app->getOne($id);
        if (!$datos) {
            $alerta = ['mensaje' => 'La orden seleccionada no existe.', 'tipo' => 'error'];
            $ordens = $app->getAll();
            $plantilla = __DIR__ . '/../templates/admin/orden/index.php';
            break;
        }
        $datos['conceptos'] = $app->getDetalles($id);
        foreach ($ordenService->obtenerVehiculos() as $vehiculo) {
            if ((int) $vehiculo['id_vehiculo'] === (int) $datos['id_vehiculo']) {
                $datos['vehiculo_texto'] = trim(
                    $vehiculo['matricula'] . ' · ' . $vehiculo['marca'] . ' ' . $vehiculo['modelo']
                );
                $datos['cliente_texto'] = trim(
                    ($vehiculo['cliente_nombre'] ?? '') . ' ' .
                    ($vehiculo['primer_apellido'] ?? '') . ' ' .
                    ($vehiculo['segundo_apellido'] ?? '')
                );
                break;
            }
        }
        $plantilla = __DIR__ . '/../templates/admin/orden/ver.php';
        break;

    case 'details':
        header('Location: orden.php?accion=update&id=' . rawurlencode((string) $id));
        exit;

    case 'read':
    default:
        $ordens = $app->getAll();
        $plantilla = __DIR__ . '/../templates/admin/orden/index.php';
        break;
}

require_once __DIR__ . '/../templates/admin/sidebar.html';
require $plantilla;
require_once __DIR__ . '/../templates/admin/footer.html';
?>
