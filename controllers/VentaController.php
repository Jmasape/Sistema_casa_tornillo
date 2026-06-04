<?php
/**
 * Controlador de Ventas (módulo POS con ticket imprimible)
 *
 * Acceso:
 *   ADMIN   → acceso total (puede elegir sucursal)
 *   VENDEDOR → solo sus ventas en su sucursal
 *   ALMACEN → SIN ACCESO (usa "Registrar Salida" para sus necesidades)
 */
class VentaController
{
    private Producto         $productoModel;
    private SalidaInventario $salidaModel;

    private const CART_KEY = 'carrito_venta';

    public function __construct()
    {
        // Solo ADMIN y VENDEDOR pueden registrar ventas con ticket
        if (!hasRole('ADMIN') && !hasRole('VENDEDOR')) {
            flash('error', 'El módulo de ventas es exclusivo para Vendedores y Administradores. '
                . 'Si necesita registrar una salida de stock, use "Registrar Salida".');
            header('Location: ' . url('dashboard'));
        }
        $this->productoModel = new Producto();
        $this->salidaModel   = new SalidaInventario();
    }

    // ── CARRITO ────────────────────────────────────────────────

    private function getCarrito(): array
    {
        return $_SESSION[self::CART_KEY] ?? [];
    }

    private function setCarrito(array $carrito): void
    {
        $_SESSION[self::CART_KEY] = $carrito;
    }

    private function totalCarrito(array $carrito): float
    {
        return array_sum(array_column($carrito, 'subtotal'));
    }

    // ── FORMULARIO PRINCIPAL ──────────────────────────────────

    public function nueva(): void
    {
        $carrito    = $this->getCarrito();
        $total      = $this->totalCarrito($carrito);
        $productos  = $this->productoModel->getAllForSelect();
        $sucursales = [];
        if (hasRole('ADMIN') && class_exists('Sucursal')) {
            try { $sucursales = (new Sucursal())->getAllForSelect(); } catch (\Throwable) {}
        }
        $flash     = getFlash();
        $csrfToken = generateCsrfToken();
        require_once __DIR__ . '/../views/ventas/nueva.php';
    }

    // ── OPERACIONES CARRITO (AJAX JSON) ───────────────────────

    public function agregar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['ok' => false, 'error' => 'Token inválido.']); exit;
        }

        $idProd   = (int)($_POST['id_producto']      ?? 0);
        $cantidad = (int)($_POST['cantidad']          ?? 1);
        $precio   = (float)($_POST['precio_unitario'] ?? 0);

        if ($idProd <= 0 || $cantidad <= 0) {
            echo json_encode(['ok' => false, 'error' => 'Datos inválidos.']); exit;
        }

        $producto = $this->productoModel->findById($idProd);
        if (!$producto) {
            echo json_encode(['ok' => false, 'error' => 'Producto no encontrado.']); exit;
        }

        $stockDisp     = (int)$producto['stock_actual'];
        $carrito       = $this->getCarrito();
        $cantActual    = isset($carrito[$idProd]) ? (int)$carrito[$idProd]['cantidad'] : 0;
        $cantidadTotal = $cantActual + $cantidad;

        if ($cantidadTotal > $stockDisp) {
            echo json_encode([
                'ok'    => false,
                'error' => "Stock insuficiente. Disponible: {$stockDisp}, en carrito: {$cantActual}.",
            ]); exit;
        }

        if ($precio <= 0) {
            $precio = (float)($producto['precio_costo'] ?? 0);
        }

        $carrito[$idProd] = [
            'id_producto'     => $idProd,
            'codigo'          => $producto['codigo'],
            'nombre'          => $producto['nombre'],
            'cantidad'        => $cantidadTotal,
            'precio_unitario' => $precio,
            'subtotal'        => $cantidadTotal * $precio,
            'stock_actual'    => $stockDisp,
        ];

        $this->setCarrito($carrito);

        echo json_encode([
            'ok'      => true,
            'carrito' => array_values($carrito),
            'total'   => $this->totalCarrito($carrito),
            'items'   => count($carrito),
        ]);
        exit;
    }

    public function actualizarPrecio(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['ok' => false, 'error' => 'Token inválido.']); exit;
        }

        $idProd  = (int)($_POST['id_producto']      ?? 0);
        $precio  = (float)($_POST['precio_unitario'] ?? 0);
        $carrito = $this->getCarrito();

        if (!isset($carrito[$idProd]) || $precio < 0) {
            echo json_encode(['ok' => false, 'error' => 'Datos inválidos.']); exit;
        }

        $carrito[$idProd]['precio_unitario'] = $precio;
        $carrito[$idProd]['subtotal']        = $carrito[$idProd]['cantidad'] * $precio;
        $this->setCarrito($carrito);

        echo json_encode(['ok' => true, 'total' => $this->totalCarrito($carrito)]);
        exit;
    }

    public function quitar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['ok' => false, 'error' => 'Token inválido.']); exit;
        }

        $idProd  = (int)($_POST['id_producto'] ?? 0);
        $carrito = $this->getCarrito();
        unset($carrito[$idProd]);
        $this->setCarrito($carrito);

        echo json_encode([
            'ok'      => true,
            'carrito' => array_values($carrito),
            'total'   => $this->totalCarrito($carrito),
            'items'   => count($carrito),
        ]);
        exit;
    }

    public function limpiar(): void
    {
        unset($_SESSION[self::CART_KEY]);
        header('Location: ' . BASE_URL . '/index.php?page=ventas');
        exit;
    }

    // ── CONFIRMAR VENTA ───────────────────────────────────────

    public function confirmar(): void
    {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            flash('error', 'Token de seguridad inválido.');
            header('Location: ' . BASE_URL . '/index.php?page=ventas'); exit;
        }

        $carrito = $this->getCarrito();
        if (empty($carrito)) {
            flash('error', 'El carrito está vacío. Agregue al menos un producto.');
            header('Location: ' . BASE_URL . '/index.php?page=ventas'); exit;
        }

        $idSucursal = hasRole('ADMIN')
            ? (!empty($_POST['id_sucursal']) ? (int)$_POST['id_sucursal'] : null)
            : ($_SESSION['id_sucursal'] ?? null);

        $cliente     = trim($_POST['cliente']     ?? '');
        $comprobante = trim($_POST['comprobante'] ?? 'TICKET');
        $observacion = trim($_POST['observacion'] ?? '');

        // Pre-validar stock de TODOS los ítems
        $errores = [];
        foreach ($carrito as $idProd => $item) {
            $prod = $this->productoModel->findById((int)$idProd);
            if (!$prod) {
                $errores[] = "Producto \"{$item['nombre']}\" ya no existe.";
            } elseif ((int)$prod['stock_actual'] < $item['cantidad']) {
                $errores[] = sprintf(
                    'Stock insuficiente para "%s": disponible %d, solicitado %d.',
                    $item['nombre'], $prod['stock_actual'], $item['cantidad']
                );
            }
        }

        if (!empty($errores)) {
            flash('error', implode(' · ', $errores));
            header('Location: ' . BASE_URL . '/index.php?page=ventas'); exit;
        }

        // Procesar ítems
        $idSalidas = [];
        $motivo    = $cliente ?: ('Venta ' . date('d/m/Y H:i'));

        try {
            foreach ($carrito as $idProd => $item) {
                $idSalidas[] = $this->salidaModel->create([
                    'fecha'       => date('Y-m-d'),
                    'cantidad'    => $item['cantidad'],
                    'motivo'      => $motivo,
                    'tipo_salida' => 'VENTA',
                    'id_producto' => $item['id_producto'],
                    'id_usuario'  => $_SESSION['usuario_id'],
                    'id_sucursal' => $idSucursal,
                ]);
            }
        } catch (AppException $e) {
            flash('error', $e->getMessage());
            header('Location: ' . BASE_URL . '/index.php?page=ventas'); exit;
        } catch (\PDOException $e) {
            appLog('error', 'Confirmar venta: ' . $e->getMessage());
            flash('error', 'Error al procesar la venta.');
            header('Location: ' . BASE_URL . '/index.php?page=ventas'); exit;
        }

        // Guardar ticket en sesión
        $referencia = sprintf('VTA-%s-%06d', date('Y'), $idSalidas[0] ?? 0);

        $sucursalNombre = '';
        if ($idSucursal && class_exists('Sucursal')) {
            try {
                $s = (new Sucursal())->findById($idSucursal);
                $sucursalNombre = $s['nombre'] ?? '';
            } catch (\Throwable) {}
        } elseif (!empty($_SESSION['sucursal_nombre'])) {
            $sucursalNombre = $_SESSION['sucursal_nombre'];
        }

        $_SESSION['ultimo_ticket'] = [
            'referencia'  => $referencia,
            'comprobante' => $comprobante,
            'fecha'       => date('d/m/Y'),
            'hora'        => date('H:i:s'),
            'cliente'     => $cliente ?: 'Venta directa',
            'observacion' => $observacion,
            'vendedor'    => trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? '')),
            'sucursal'    => $sucursalNombre ?: APP_NAME,
            'items'       => array_values($carrito),
            'total'       => $this->totalCarrito($carrito),
            'ids_salida'  => $idSalidas,
            'generado_en' => time(),
        ];

        appLog('info', "Venta {$referencia}: " . count($carrito) . " ítem(s)");
        unset($_SESSION[self::CART_KEY]);

        header('Location: ' . BASE_URL . '/index.php?page=ventas&action=ticket');
        exit;
    }

    // ── TICKET ────────────────────────────────────────────────

    public function ticket(): void
    {
        $ticket = $_SESSION['ultimo_ticket'] ?? null;

        if (!$ticket) {
            flash('error', 'No hay ninguna venta reciente para mostrar.');
            header('Location: ' . BASE_URL . '/index.php?page=ventas'); exit;
        }

        if ((time() - ($ticket['generado_en'] ?? 0)) > 7200) {
            unset($_SESSION['ultimo_ticket']);
            flash('error', 'El ticket ha expirado. Registre una nueva venta.');
            header('Location: ' . BASE_URL . '/index.php?page=ventas'); exit;
        }

        require_once __DIR__ . '/../views/ventas/ticket.php';
    }
}
