<?php
/**
 * Controlador de Productos
 */
class ProductoController
{
    private Producto  $model;
    private Proveedor $proveedorModel;
    private Categoria $categoriaModel;

    public function __construct()
    {
        $this->model          = new Producto();
        $this->proveedorModel = new Proveedor();
        $this->categoriaModel = new Categoria();
    }

    public function index(): void
    {
        $page       = max(1, (int)($_GET['p'] ?? 1));
        $productos  = $this->model->getAll($page, ITEMS_PER_PAGE);
        $total      = $this->model->countAll();
        $totalPages = (int)ceil($total / ITEMS_PER_PAGE);
        $flash      = getFlash();
        require_once __DIR__ . '/../views/productos/index.php';
    }

    public function create(): void
    {
        requireRole('ADMIN');
        $proveedores = $this->proveedorModel->getAllForSelect();
        $categorias  = $this->categoriaModel->getAllForSelect();
        $error       = null;
        $datos       = [];
        $flash       = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } else {
                $datos = $_POST;
                try {
                    $id = $this->model->create($datos);
                    auditar('CREAR', 'productos', "Producto #{$id}: " . ($datos['codigo'] ?? ''));
                    flash('success', 'Producto creado exitosamente.');
                    header('Location: ' . url('productos'));
                } catch (AppException $e) {
                    $error = $e->getMessage();
                } catch (\PDOException $e) {
                    appLog('error', 'Crear producto: ' . $e->getMessage());
                    $error = 'Error interno al crear el producto.';
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/productos/create.php';
    }

    public function edit(int $id): void
    {
        requireRole('ADMIN');
        $producto = $this->model->findById($id);
        if (!$producto) {
            flash('error', 'Producto no encontrado.');
            header('Location: ' . url('productos'));
        }

        $proveedores = $this->proveedorModel->getAllForSelect();
        $categorias  = $this->categoriaModel->getAllForSelect();
        $error       = null;
        $flash       = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } else {
                try {
                    $this->model->update($id, $_POST);
                    auditar('EDITAR', 'productos', "Producto #{$id}");
                    flash('success', 'Producto actualizado.');
                    header('Location: ' . url('productos'));
                } catch (AppException $e) {
                    $error    = $e->getMessage();
                    $producto = array_merge($producto, $_POST);
                } catch (\PDOException $e) {
                    appLog('error', 'Editar producto: ' . $e->getMessage());
                    $error = 'Error interno.';
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/productos/edit.php';
    }

    public function delete(int $id): void
    {
        requireRole('ADMIN');
        if (!verifyCsrfToken($_POST['csrf_token'] ?? $_GET['csrf'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } else {
            $this->model->deactivate($id);
            auditar('DESACTIVAR', 'productos', "Producto #{$id}");
            flash('success', 'Producto desactivado.');
        }
        header('Location: ' . url('productos'));
    }

    public function search(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $q = trim($_GET['q'] ?? '');
        echo json_encode(strlen($q) >= 2 ? $this->model->search($q) : []);
        exit;
    }

    /** Kardex — historial de movimientos de un producto */
    public function kardex(int $id): void
    {
        $producto = $this->model->findById($id);
        if (!$producto) {
            flash('error', 'Producto no encontrado.');
            header('Location: ' . url('productos'));
        }

        $movimientos = $this->model->getMovimientos($id);

        // Calcular saldo acumulado en PHP
        $saldo = 0;
        foreach ($movimientos as &$mov) {
            if ($mov['tipo'] === 'ENTRADA') {
                $saldo += (int)$mov['cantidad'];
            } else {
                $saldo -= (int)$mov['cantidad'];
            }
            $mov['saldo'] = $saldo;
        }
        unset($mov);

        $flash = getFlash();
        require_once __DIR__ . '/../views/productos/kardex.php';
    }

    /** Importar productos desde CSV (ADMIN) */
    public function importarCSV(): void
    {
        requireRole('ADMIN');
        $resultado = null;
        $error     = null;
        $flash     = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } elseif (empty($_FILES['csv_file']['tmp_name'])) {
                $error = 'Seleccione un archivo CSV.';
            } else {
                $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
                if (!$handle) {
                    $error = 'No se pudo leer el archivo.';
                } else {
                    // Detectar BOM UTF-8
                    $bom = fread($handle, 3);
                    if ($bom !== "\xEF\xBB\xBF") {
                        fseek($handle, 0);
                    }

                    $headers = fgetcsv($handle, 1000, ',');
                    $headers = array_map('strtolower', array_map('trim', $headers ?? []));
                    $filas   = [];

                    while (($fila = fgetcsv($handle, 1000, ',')) !== false) {
                        if (count($fila) < 2) continue;
                        $filas[] = array_combine(
                            array_slice($headers, 0, count($fila)),
                            $fila
                        );
                    }
                    fclose($handle);

                    $resultado = $this->model->importarCSV($filas);
                    auditar('IMPORTAR_CSV', 'productos', "Importados: {$resultado['importados']}, Omitidos: {$resultado['omitidos']}");
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/productos/import.php';
    }
}
