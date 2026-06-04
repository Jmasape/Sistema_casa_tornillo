<?php
/**
 * Controlador de Usuarios (solo ADMIN)
 */
class UsuarioController
{
    private Usuario   $model;
    private Rol       $rolModel;
    private Sucursal  $sucursalModel;

    public function __construct()
    {
        requireRole('ADMIN');
        $this->model         = new Usuario();
        $this->rolModel      = new Rol();
        $this->sucursalModel = new Sucursal();
    }

    /** Listar usuarios con roles y sucursal */
    public function index(): void
    {
        $usuarios = $this->model->getAll();
        $flash    = getFlash();
        require_once __DIR__ . '/../views/usuarios/index.php';
    }

    /** Crear usuario: GET formulario, POST procesar */
    public function create(): void
    {
        $roles     = $this->rolModel->getAll();
        $sucursales = $this->sucursalModel->getAllForSelect();
        $error     = null;
        $datos     = [];
        $flash     = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } elseif (($_POST['password'] ?? '') !== ($_POST['password_confirm'] ?? '')) {
                $error = 'Las contraseñas no coinciden.';
                $datos = $_POST;
            } elseif (strlen($_POST['password'] ?? '') < 8) {
                $error = 'La contraseña debe tener al menos 8 caracteres.';
                $datos = $_POST;
            } elseif ($this->model->emailExists($_POST['correo'] ?? '')) {
                $error = 'El correo electrónico ya está registrado.';
                $datos = $_POST;
            } else {
                try {
                    $id = $this->model->create($_POST);
                    appLog('info', "Usuario #{$id} creado: " . ($_POST['correo'] ?? ''));
                    flash('success', 'Usuario creado exitosamente.');
                    header('Location: ' . url('usuarios'));
                } catch (PDOException $e) {
                    appLog('error', 'Crear usuario: ' . $e->getMessage());
                    $error = 'Error interno al crear el usuario.';
                    $datos = $_POST;
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/usuarios/create.php';
    }

    /** Cambiar rol del usuario */
    public function asignarRol(int $id): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } elseif (!empty($_POST['id_rol'])) {
            $this->model->updateRol($id, (int)$_POST['id_rol']);
            appLog('info', "Rol cambiado usuario #{$id} → rol #{$_POST['id_rol']}");
            flash('success', 'Rol actualizado correctamente.');
        } else {
            flash('error', 'Seleccione un rol.');
        }
        header('Location: ' . url('usuarios'));
    }

    /** Cambiar sucursal del usuario */
    public function asignarSucursal(int $id): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } else {
            $idSuc = !empty($_POST['id_sucursal']) ? (int)$_POST['id_sucursal'] : null;
            $this->model->updateSucursal($id, $idSuc);
            appLog('info', "Sucursal cambiada usuario #{$id} → sucursal #{$idSuc}");
            flash('success', 'Sucursal actualizada correctamente.');
        }
        header('Location: ' . url('usuarios'));
    }

    /** Desactivar usuario */
    public function deactivate(int $id): void
    {
        if ($id === (int)$_SESSION['usuario_id']) {
            flash('error', 'No puede desactivar su propia cuenta.');
        } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? $_GET['csrf'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } else {
            $this->model->deactivate($id);
            appLog('info', "Usuario #{$id} desactivado.");
            flash('success', 'Usuario desactivado correctamente.');
        }
        header('Location: ' . url('usuarios'));
    }
}
