<?php
/**
 * Controlador de Proveedores (CRUD completo)
 * Solo ADMIN puede crear/editar/desactivar.
 * ALMACEN puede ver el listado.
 */
class ProveedorController
{
    private Proveedor $model;

    public function __construct()
    {
        $this->model = new Proveedor();
    }

    public function index(): void
    {
        $page       = max(1, (int)($_GET['p'] ?? 1));
        $proveedores = $this->model->getAll($page, 12);
        $total      = $this->model->countAll();
        $totalPages = (int)ceil($total / 12);
        $flash      = getFlash();
        require_once __DIR__ . '/../views/proveedores/index.php';
    }

    public function create(): void
    {
        requireRole('ADMIN');
        $error = null;
        $datos = [];
        $flash = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } else {
                try {
                    $id = $this->model->create($_POST);
                    auditar('CREAR', 'proveedores', "Proveedor #{$id}: " . ($_POST['nombre'] ?? ''));
                    flash('success', 'Proveedor creado exitosamente.');
                    header('Location: ' . url('proveedores'));
                } catch (AppException $e) {
                    $error = $e->getMessage();
                    $datos = $_POST;
                } catch (\PDOException $e) {
                    appLog('error', 'Crear proveedor: ' . $e->getMessage());
                    $error = 'Error interno al crear el proveedor.';
                    $datos = $_POST;
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/proveedores/create.php';
    }

    public function edit(int $id): void
    {
        requireRole('ADMIN');
        $proveedor = $this->model->findById($id);
        if (!$proveedor) {
            flash('error', 'Proveedor no encontrado.');
            header('Location: ' . url('proveedores'));
        }

        $error = null;
        $flash = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } else {
                try {
                    $this->model->update($id, $_POST);
                    auditar('EDITAR', 'proveedores', "Proveedor #{$id}");
                    flash('success', 'Proveedor actualizado.');
                    header('Location: ' . url('proveedores'));
                } catch (AppException $e) {
                    $error     = $e->getMessage();
                    $proveedor = array_merge($proveedor, $_POST);
                } catch (\PDOException $e) {
                    appLog('error', 'Editar proveedor: ' . $e->getMessage());
                    $error = 'Error interno al actualizar.';
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/proveedores/edit.php';
    }

    public function delete(int $id): void
    {
        requireRole('ADMIN');
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } else {
            $this->model->deactivate($id);
            auditar('DESACTIVAR', 'proveedores', "Proveedor #{$id}");
            flash('success', 'Proveedor desactivado.');
        }
        header('Location: ' . url('proveedores'));
    }
}
