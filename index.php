<?php
/**
 * Router principal — La Casa del Tornillo S.R.L. v2
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

require_once __DIR__ . '/includes/auth_check.php';

$page   = preg_replace('/[^a-z0-9_]/', '', strtolower($_GET['page']   ?? 'login'));
$action = preg_replace('/[^a-z0-9_]/', '', strtolower($_GET['action'] ?? 'index'));

// Rutas públicas (no requieren sesión)
$rutasPublicas = ['login', 'logout'];
if (!in_array($page, $rutasPublicas, true)) {
    checkAuth();
}

// Precargar modelos base
foreach ([
    'AppException', 'Rol', 'Proveedor', 'Usuario', 'Producto',
    'EntradaInventario', 'SalidaInventario',
] as $cls) {
    $file = __DIR__ . '/models/' . $cls . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
}

// Modelos opcionales (pueden no existir si las migraciones no se han ejecutado)
foreach (['Sucursal', 'Categoria', 'AuditoriaLog', 'OrdenCompra'] as $cls) {
    $file = __DIR__ . '/models/' . $cls . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
}

try {
    switch ($page) {

        case 'login':
            require_once __DIR__ . '/controllers/AuthController.php';
            (new AuthController())->login();
            break;

        case 'logout':
            require_once __DIR__ . '/controllers/AuthController.php';
            (new AuthController())->logout();
            break;

        case 'dashboard':
        case '':
            require_once __DIR__ . '/controllers/DashboardController.php';
            (new DashboardController())->index();
            break;

        case 'productos':
            require_once __DIR__ . '/controllers/ProductoController.php';
            $ctrl = new ProductoController();
            match ($action) {
                'create'   => $ctrl->create(),
                'edit'     => $ctrl->edit((int)($_GET['id'] ?? 0)),
                'delete'   => $ctrl->delete((int)($_GET['id'] ?? 0)),
                'search'   => $ctrl->search(),
                'kardex'   => $ctrl->kardex((int)($_GET['id'] ?? 0)),
                'importar' => $ctrl->importarCSV(),
                default    => $ctrl->index(),
            };
            break;

        case 'proveedores':
            require_once __DIR__ . '/controllers/ProveedorController.php';
            $ctrl = new ProveedorController();
            match ($action) {
                'create' => $ctrl->create(),
                'edit'   => $ctrl->edit((int)($_GET['id'] ?? 0)),
                'delete' => $ctrl->delete((int)($_GET['id'] ?? 0)),
                default  => $ctrl->index(),
            };
            break;

        case 'categorias':
            require_once __DIR__ . '/controllers/CategoriaController.php';
            $ctrl = new CategoriaController();
            match ($action) {
                'create' => $ctrl->create(),
                'edit'   => $ctrl->edit((int)($_GET['id'] ?? 0)),
                'delete' => $ctrl->delete((int)($_GET['id'] ?? 0)),
                default  => $ctrl->index(),
            };
            break;

        case 'inventario':
            require_once __DIR__ . '/controllers/InventarioController.php';
            $ctrl = new InventarioController();
            match ($action) {
                'entrada'          => $ctrl->entradaForm(),
                'registrarentrada' => $ctrl->registrarEntrada(),
                'salida'           => $ctrl->salidaForm(),
                'registrarsalida'  => $ctrl->registrarSalida(),
                'getstock'         => $ctrl->getStockProducto((int)($_GET['id'] ?? 0)),
                default            => $ctrl->salidaForm(),
            };
            break;

        case 'ventas':
            require_once __DIR__ . '/controllers/VentaController.php';
            $ctrl = new VentaController();
            match ($action) {
                'agregar'          => $ctrl->agregar(),
                'actualizarprecio' => $ctrl->actualizarPrecio(),
                'quitar'           => $ctrl->quitar(),
                'confirmar'        => $ctrl->confirmar(),
                'ticket'           => $ctrl->ticket(),
                'limpiar'          => $ctrl->limpiar(),
                default            => $ctrl->nueva(),
            };
            break;

        case 'ordenes':
            if (!class_exists('OrdenCompra')) {
                flash('error', 'Módulo de órdenes no disponible. Ejecute migration_profesional.sql.');
                header('Location: ' . BASE_URL . '/index.php?page=dashboard');
                exit;
            }
            require_once __DIR__ . '/controllers/OrdenCompraController.php';
            $ctrl = new OrdenCompraController();
            match ($action) {
                'create'        => $ctrl->create(),
                'show'          => $ctrl->show((int)($_GET['id'] ?? 0)),
                'cambiarestado' => $ctrl->cambiarEstado((int)($_GET['id'] ?? 0)),
                'recepcionar'   => $ctrl->recepcionar((int)($_GET['id'] ?? 0)),
                default         => $ctrl->index(),
            };
            break;

        case 'reportes':
            require_once __DIR__ . '/controllers/ReporteController.php';
            $ctrl = new ReporteController();
            match ($action) {
                'stock'       => $ctrl->stockActual(),
                'movimientos' => $ctrl->movimientos(),
                'misventas'   => $ctrl->misVentas(),
                'exportarcsv' => $ctrl->exportarCSV(),
                default       => $ctrl->stockActual(),
            };
            break;

        case 'usuarios':
            require_once __DIR__ . '/controllers/UsuarioController.php';
            $ctrl = new UsuarioController();
            match ($action) {
                'create'          => $ctrl->create(),
                'asignarrol'      => $ctrl->asignarRol((int)($_GET['id'] ?? 0)),
                'asignarsucursal' => $ctrl->asignarSucursal((int)($_GET['id'] ?? 0)),
                'deactivate'      => $ctrl->deactivate((int)($_GET['id'] ?? 0)),
                default           => $ctrl->index(),
            };
            break;

        case 'sucursales':
            require_once __DIR__ . '/controllers/SucursalController.php';
            $ctrl = new SucursalController();
            match ($action) {
                'create' => $ctrl->create(),
                default  => $ctrl->index(),
            };
            break;

        case 'perfil':
            require_once __DIR__ . '/controllers/PerfilController.php';
            $ctrl = new PerfilController();
            match ($action) {
                'actualizardatos' => $ctrl->actualizarDatos(),
                'cambiarpassword' => $ctrl->cambiarPassword(),
                default           => $ctrl->index(),
            };
            break;

        case 'auditoria':
            if (!class_exists('AuditoriaLog')) {
                flash('error', 'Módulo de auditoría no disponible. Ejecute migration_profesional.sql.');
                header('Location: ' . BASE_URL . '/index.php?page=dashboard');
                exit;
            }
            require_once __DIR__ . '/controllers/AuditoriaController.php';
            (new AuditoriaController())->index();
            break;

        default:
            http_response_code(404);
            echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>404</title></head>
                  <body style="font-family:sans-serif;text-align:center;padding:4rem;">
                  <h1 style="color:#1a3c5e;">404</h1><p>Página no encontrada</p>
                  <a href="' . BASE_URL . '/index.php?page=dashboard">← Volver al inicio</a>
                  </body></html>';
            break;
    }

} catch (\Throwable $e) {
    // ── IMPORTANTE: NO redirigir al dashboard desde aquí.
    // Si el dashboard mismo falla y redirige al dashboard → bucle infinito.
    appLog('error', "[{$page}] " . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

    // Si el error ocurre en el dashboard o en la raíz, mostrar error estático
    if (in_array($page, ['dashboard', ''], true)) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">
              <title>Error — La Casa del Tornillo</title>
              <link rel="stylesheet" href="' . BASE_URL . '/assets/css/custom.css">
              <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
              </head><body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
              <div class="card shadow p-4 text-center" style="max-width:520px;width:100%;">
                <i class="bi bi-exclamation-triangle-fill text-warning" style="font-size:3rem;"></i>
                <h4 class="mt-3 fw-bold" style="color:#1a3c5e;">Error al cargar el Dashboard</h4>
                <p class="text-muted">Es posible que falten migraciones de base de datos.</p>
                <div class="alert alert-warning text-start small mt-2">
                  <strong>Pasos para solucionar:</strong>
                  <ol class="mb-0 mt-1">
                    <li>Importar <code>database/migration_sucursal.sql</code> en phpMyAdmin</li>
                    <li>Importar <code>database/migration_profesional.sql</code> en phpMyAdmin</li>
                    <li>Recargar esta página</li>
                  </ol>
                </div>
                <div class="text-muted small mb-3">
                  <code>' . htmlspecialchars($e->getMessage(), ENT_QUOTES) . '</code>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                  <a href="' . BASE_URL . '/index.php?page=dashboard" class="btn btn-primary btn-sm">Reintentar</a>
                  <a href="' . BASE_URL . '/index.php?page=logout"    class="btn btn-outline-secondary btn-sm">Cerrar sesión</a>
                </div>
              </div>
              <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
              </body></html>';
        exit;
    }

    // Para cualquier otra página, flash + redirect al dashboard
    flash('error', 'Ocurrió un error inesperado. Contacte al administrador.');
    header('Location: ' . BASE_URL . '/index.php?page=dashboard');
    exit;
}
