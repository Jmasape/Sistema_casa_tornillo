<?php
/**
 * Controlador de Inventario (Entradas y Salidas)
 *
 * Permisos:
 *  ADMIN   → entradas y salidas de CUALQUIER sucursal (elige en el form)
 *  ALMACEN → entradas y salidas de su propia sucursal
 *  VENDEDOR → solo salidas tipo VENTA en su propia sucursal
 */
class InventarioController
{
    private EntradaInventario $entradaModel;
    private SalidaInventario  $salidaModel;
    private Producto           $productoModel;

    public function __construct()
    {
        $this->entradaModel  = new EntradaInventario();
        $this->salidaModel   = new SalidaInventario();
        $this->productoModel = new Producto();
    }

    // ── HELPERS ─────────────────────────────────────────────

    private function puedeEntrada(): bool
    {
        return hasRole('ADMIN') || hasRole('ALMACEN');
    }

    private function puedeSalida(): bool
    {
        return hasRole('ADMIN') || hasRole('ALMACEN') || hasRole('VENDEDOR');
    }

    private function esVendedorPuro(): bool
    {
        return hasRole('VENDEDOR') && !hasRole('ALMACEN') && !hasRole('ADMIN');
    }

    /**
     * Determina la sucursal del movimiento:
     * - ADMIN: la que eligió en el formulario (o null si no eligió)
     * - Otros: su propia sucursal de sesión
     */
    private function resolverSucursal(): ?int
    {
        if (hasRole('ADMIN')) {
            $idPost = (int)($_POST['id_sucursal'] ?? 0);
            return $idPost > 0 ? $idPost : null;
        }
        return $_SESSION['id_sucursal'] ? (int)$_SESSION['id_sucursal'] : null;
    }

    /** Carga la lista de sucursales solo si se necesita para el form (ADMIN) */
    private function getSucursales(): array
    {
        if (!hasRole('ADMIN') || !class_exists('Sucursal')) {
            return [];
        }
        try {
            return (new Sucursal())->getAllForSelect();
        } catch (\Throwable) {
            return [];
        }
    }

    // ── ENTRADAS ─────────────────────────────────────────────

    public function entradaForm(): void
    {
        if (!$this->puedeEntrada()) {
            flash('error', 'No tiene permisos para registrar entradas.');
            header('Location: ' . url('dashboard'));
        }

        $productos      = $this->productoModel->getAllForSelect();
        $sucursales     = $this->getSucursales();   // vacío para no-ADMIN
        $motivosIngreso = EntradaInventario::MOTIVOS;
        $flash          = getFlash();
        $csrfToken      = generateCsrfToken();
        require_once __DIR__ . '/../views/inventario/entrada.php';
    }

    public function registrarEntrada(): void
    {
        if (!$this->puedeEntrada()) {
            flash('error', 'No tiene permisos para registrar entradas.');
            header('Location: ' . url('dashboard'));
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            header('Location: ' . url('inventario','entrada'));
        }

        try {
            $data = array_merge($_POST, [
                'id_usuario'  => $_SESSION['usuario_id'],
                'id_sucursal' => $this->resolverSucursal(),
            ]);
            $id = $this->entradaModel->create($data);
            appLog('info', sprintf('Entrada #%d prod=%s cant=%s suc=%s',
                $id, $_POST['id_producto'] ?? '?', $_POST['cantidad'] ?? '?',
                $data['id_sucursal'] ?? 'global'));
            flash('success', 'Entrada de inventario registrada exitosamente.');
        } catch (AppException $e) {
            flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            appLog('error', 'Registrar entrada: ' . $e->getMessage());
            flash('error', 'Error interno al registrar la entrada.');
        }

        header('Location: ' . url('inventario','entrada'));
    }

    // ── SALIDAS ──────────────────────────────────────────────

    public function salidaForm(): void
    {
        if (!$this->puedeSalida()) {
            flash('error', 'No tiene permisos para registrar salidas.');
            header('Location: ' . url('dashboard'));
        }

        $esVendedor  = $this->esVendedorPuro();
        $tiposSalida = $esVendedor ? SalidaInventario::TIPOS_VENDEDOR : SalidaInventario::TIPOS;
        $productos   = $this->productoModel->getAllForSelect();
        $sucursales  = $this->getSucursales();
        $flash       = getFlash();
        $csrfToken   = generateCsrfToken();
        require_once __DIR__ . '/../views/inventario/salida.php';
    }

    public function registrarSalida(): void
    {
        if (!$this->puedeSalida()) {
            flash('error', 'No tiene permisos para registrar salidas.');
            header('Location: ' . url('dashboard'));
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            header('Location: ' . url('inventario','salida'));
        }

        // Forzar VENTA para VENDEDOR (seguridad backend)
        if ($this->esVendedorPuro()) {
            $_POST['tipo_salida'] = 'VENTA';
        }

        try {
            $data = array_merge($_POST, [
                'id_usuario'  => $_SESSION['usuario_id'],
                'id_sucursal' => $this->resolverSucursal(),
            ]);
            $id = $this->salidaModel->create($data);
            appLog('info', sprintf('Salida #%d [%s] prod=%s cant=%s suc=%s',
                $id, $_POST['tipo_salida'] ?? 'VENTA',
                $_POST['id_producto'] ?? '?', $_POST['cantidad'] ?? '?',
                $data['id_sucursal'] ?? 'global'));
            flash('success', 'Salida registrada exitosamente.');
        } catch (AppException $e) {
            flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            appLog('error', 'Registrar salida: ' . $e->getMessage());
            flash('error', 'Error interno al registrar la salida.');
        }

        header('Location: ' . url('inventario','salida'));
    }

    // ── AJAX ─────────────────────────────────────────────────

    public function getStockProducto(int $id): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'ID inválido']);
            exit;
        }

        $producto = $this->productoModel->findById($id);
        if (!$producto) {
            http_response_code(404);
            echo json_encode(['error' => 'Producto no encontrado']);
            exit;
        }

        $response = [
            'stock_actual' => (int)$producto['stock_actual'],
            'stock_minimo' => (int)$producto['stock_minimo'],
            'nombre'       => $producto['nombre'],
            'codigo'       => $producto['codigo'],
            'precio_costo' => $producto['precio_costo'],
        ];

        // Stock de la sucursal seleccionada (si la vista existe)
        $idSucUrl = (int)($_GET['sucursal'] ?? 0);
        $idSuc    = $idSucUrl > 0 ? $idSucUrl : ($_SESSION['id_sucursal'] ?? null);

        if ($idSuc) {
            try {
                $db   = Database::getInstance()->getConnection();
                $stmt = $db->prepare(
                    'SELECT stock_sucursal FROM v_stock_sucursal WHERE id_producto = ? AND id_sucursal = ?'
                );
                $stmt->execute([$id, $idSuc]);
                $row = $stmt->fetch();
                $response['stock_sucursal']  = $row ? (int)$row['stock_sucursal'] : 0;
            } catch (\Throwable) {}
        }

        echo json_encode($response);
        exit;
    }
}
