<?php
/**
 * Controlador de Sucursales (solo ADMIN)
 */
class SucursalController
{
    private Sucursal $model;

    public function __construct()
    {
        requireRole('ADMIN');
        $this->model = new Sucursal();
    }

    /** Listar sucursales */
    public function index(): void
    {
        $sucursales = $this->model->getAll();
        $flash      = getFlash();
        require_once __DIR__ . '/../views/sucursales/index.php';
    }

    /** Crear sucursal: GET form, POST procesar */
    public function create(): void
    {
        $error = null;
        $datos = [];
        $flash = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } elseif (empty($_POST['nombre']) || empty($_POST['ciudad'])) {
                $error = 'Nombre y ciudad son requeridos.';
                $datos = $_POST;
            } else {
                try {
                    $id = $this->model->create($_POST);
                    appLog('info', "Sucursal #{$id} creada: " . ($_POST['nombre'] ?? ''));
                    flash('success', 'Sucursal creada exitosamente.');
                    header('Location: ' . url('sucursales'));
                } catch (PDOException $e) {
                    appLog('error', 'Crear sucursal: ' . $e->getMessage());
                    $error = 'Error al crear la sucursal.';
                    $datos = $_POST;
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/sucursales/create.php';
    }
}
