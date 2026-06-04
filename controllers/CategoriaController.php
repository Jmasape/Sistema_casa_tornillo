<?php
/**
 * Controlador de Categorías de Productos (solo ADMIN)
 */
class CategoriaController
{
    private Categoria $model;

    public function __construct()
    {
        requireRole('ADMIN');
        $this->model = new Categoria();
    }

    public function index(): void
    {
        $categorias = $this->model->getAll();
        $flash      = getFlash();
        require_once __DIR__ . '/../views/categorias/index.php';
    }

    public function create(): void
    {
        $error = null;
        $datos = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } elseif (empty($_POST['nombre'])) {
                $error = 'El nombre es requerido.';
                $datos = $_POST;
            } else {
                try {
                    $id = $this->model->create($_POST);
                    auditar('CREAR', 'categorias', "Categoría #{$id}: " . ($_POST['nombre'] ?? ''));
                    flash('success', 'Categoría creada.');
                    header('Location: ' . url('categorias'));
                } catch (\PDOException $e) {
                    if (str_contains($e->getMessage(), 'Duplicate')) {
                        $error = 'Ya existe una categoría con ese nombre.';
                    } else {
                        $error = 'Error al crear la categoría.';
                    }
                    $datos = $_POST;
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/categorias/create.php';
    }

    public function edit(int $id): void
    {
        $categoria = $this->model->findById($id);
        if (!$categoria) {
            flash('error', 'Categoría no encontrada.');
            header('Location: ' . url('categorias'));
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } else {
                try {
                    $this->model->update($id, $_POST);
                    auditar('EDITAR', 'categorias', "Categoría #{$id}");
                    flash('success', 'Categoría actualizada.');
                    header('Location: ' . url('categorias'));
                } catch (\PDOException $e) {
                    $error     = str_contains($e->getMessage(), 'Duplicate')
                        ? 'Ya existe una categoría con ese nombre.'
                        : 'Error al actualizar.';
                    $categoria = array_merge($categoria, $_POST);
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/categorias/edit.php';
    }

    public function delete(int $id): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } else {
            $this->model->deactivate($id);
            auditar('DESACTIVAR', 'categorias', "Categoría #{$id}");
            flash('success', 'Categoría desactivada.');
        }
        header('Location: ' . url('categorias'));
    }
}
