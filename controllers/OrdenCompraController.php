<?php
/**
 * Controlador de Órdenes de Compra (ADMIN y ALMACEN)
 */
class OrdenCompraController
{
    private OrdenCompra  $model;
    private Proveedor    $proveedorModel;
    private Producto     $productoModel;
    private Sucursal     $sucursalModel;

    public function __construct()
    {
        if (!hasRole('ADMIN') && !hasRole('ALMACEN')) {
            flash('error', 'Sin permisos para gestionar registros de compra.');
            header('Location: ' . url('dashboard'));
        }
        $this->model          = new OrdenCompra();
        $this->proveedorModel = new Proveedor();
        $this->productoModel  = new Producto();
        $this->sucursalModel  = new Sucursal();
    }

    public function index(): void
    {
        $page       = max(1, (int)($_GET['p'] ?? 1));
        $filtros    = [
            'estado'       => $_GET['estado']       ?? '',
            'id_proveedor' => $_GET['id_proveedor'] ?? '',
        ];
        $ordenes    = $this->model->getAll($filtros, $page, 15);
        $total      = $this->model->countAll($filtros);
        $totalPages = (int)ceil($total / 15);
        $proveedores = $this->proveedorModel->getAllForSelect();
        $flash      = getFlash();
        require_once __DIR__ . '/../views/ordenes/index.php';
    }

    public function create(): void
    {
        $proveedores = $this->proveedorModel->getAllForSelect();
        $productos   = $this->productoModel->getAllForSelect();
        $sucursales  = $this->sucursalModel->getAllForSelect();
        $error       = null;
        $flash       = getFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                $error = 'Token de seguridad inválido.';
            } elseif (empty($_POST['id_proveedor'])) {
                $error = 'Seleccione un proveedor.';
            } else {
                // Construir detalles desde arrays paralelos
                $detalles = [];
                $ids      = $_POST['det_producto']  ?? [];
                $cants    = $_POST['det_cantidad']  ?? [];
                $precios  = $_POST['det_precio']    ?? [];

                foreach ($ids as $k => $idProd) {
                    if (!$idProd || (int)($cants[$k] ?? 0) <= 0) continue;
                    $detalles[] = [
                        'id_producto'    => (int)$idProd,
                        'cantidad_pedida' => (int)$cants[$k],
                        'precio_unitario' => !empty($precios[$k]) ? (float)$precios[$k] : null,
                    ];
                }

                if (empty($detalles)) {
                    $error = 'Agregue al menos un producto al registro.';
                } else {
                    try {
                        $cabecera = array_merge($_POST, ['id_usuario' => $_SESSION['usuario_id']]);
                        if (empty($cabecera['id_sucursal'])) {
                            $cabecera['id_sucursal'] = $_SESSION['id_sucursal'] ?? null;
                        }
                        $id = $this->model->create($cabecera, $detalles);
                        auditar('CREAR', 'ordenes', "OC #{$id}");
                        flash('success', 'Registro de compra creado exitosamente.');
                        header('Location: ' . BASE_URL . '/index.php?page=ordenes&action=show&id=' . $id);
                        exit;
                    } catch (\Exception $e) {
                        appLog('error', 'Crear OC: ' . $e->getMessage());
                        $error = 'Error al crear el registro: ' . $e->getMessage();
                    }
                }
            }
        }

        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/ordenes/create.php';
    }

    public function show(int $id): void
    {
        $orden = $this->model->findById($id);
        if (!$orden) {
            flash('error', 'Registro no encontrado.');
            header('Location: ' . url('ordenes'));
        }
        $flash     = getFlash();
        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/ordenes/show.php';
    }

    public function cambiarEstado(int $id): void
    {
        requireRole('ADMIN');
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } else {
            $estado = strtoupper(trim($_POST['estado'] ?? ''));
            $this->model->cambiarEstado($id, $estado);
            auditar('CAMBIAR_ESTADO', 'ordenes', "OC #{$id} → {$estado}");
            flash('success', "Estado cambiado a: {$estado}");
        }
        header('Location: ' . BASE_URL . '/index.php?page=ordenes&action=show&id=' . $id);
        exit;
    }

    public function recepcionar(int $id): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
        } else {
            try {
                $this->model->recepcionar($id, (int)$_SESSION['usuario_id']);
                auditar('RECEPCIONAR', 'ordenes', "OC #{$id} recepcionada → entradas generadas");
                flash('success', 'Registro de compra recepcionado. Entradas de inventario generadas automáticamente.');
            } catch (\Exception $e) {
                flash('error', $e->getMessage());
            }
        }
        header('Location: ' . BASE_URL . '/index.php?page=ordenes&action=show&id=' . $id);
        exit;
    }
}
