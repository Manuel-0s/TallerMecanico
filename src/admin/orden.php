<?php 
    require_once __DIR__ . '/models/auth/auth.class.php';
    require_once __DIR__ . '/models/orden/orden.class.php';
    require_once __DIR__ . '/models/servicio/servicios.class.php';
    require_once __DIR__ . '/services/cita.service.php';
    require_once __DIR__ . '/../helpers/pdf.php';

    $appAuth = new Auth();
    $appAuth -> verificarRol('Administrador');

    $app = new Orden();
    
    $accion = $_GET['accion'] ?? 'read';
    $id = $_GET['id'] ?? null;

    include_once __DIR__ . '/../templates/admin/sidebar.html';

    switch ($accion) {
        case 'create':
            break;
        case 'update':
            break;
        case 'delete':
            break;
        case 'read':
        default:
            $ordens = $app->getAll();
            include_once __DIR__ . '/../templates/admin/orden/index.php';
            break;
    }
    require_once __DIR__ . '/../templates/admin/footer.html';
?>