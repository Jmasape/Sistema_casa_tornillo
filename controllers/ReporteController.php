<?php
/**
 * Controlador de Reportes
 *
 * ADMIN: ve TODAS las sucursales, puede filtrar por cualquiera
 * ALMACEN/VENDEDOR: ve SOLO su propia sucursal (filtro forzado)
 */
class ReporteController
{
    private Producto $productoModel;

    public function __construct()
    {
        $this->productoModel = new Producto();
    }

    /**
     * Obtiene el id_sucursal de restricción para el usuario actual.
     * ADMIN → null (sin restricción)
     * Otros → su sucursal de sesión
     */
    private function sucursalRestriccion(): ?int
    {
        if (hasRole('ADMIN')) {
            return null; // sin restricción
        }
        $id = $_SESSION['id_sucursal'] ?? null;
        return $id ? (int)$id : null;
    }

    // ── STOCK ACTUAL ──────────────────────────────────────────

    public function stockActual(): void
    {
        $filtro    = trim($_GET['filtro']       ?? '');
        $idCat     = (int)($_GET['id_categoria'] ?? 0);
        $productos        = $this->productoModel->getStockReport($filtro, $idCat);
        $cantBajo         = count(array_filter($productos, fn($p) => $p['estado_stock'] !== 'NORMAL'));
        $cantNivelInicial = count(array_filter($productos, fn($p) => !empty($p['en_nivel_inicial'])));

        // Categorías para el filtro
        $categorias = [];
        if (class_exists('Categoria')) {
            try {
                $categorias = (new Categoria())->getAllForSelect();
            } catch (\Throwable) {}
        }

        // Para ADMIN: mostrar stock desglosado por sucursal
        $sucursales    = [];
        $stockSucursal = [];
        if (hasRole('ADMIN') && class_exists('Sucursal')) {
            try {
                $suc        = new Sucursal();
                $sucursales = $suc->getAllForSelect();
                $idSucFiltro = (int)($_GET['id_sucursal'] ?? 0);
                if ($idSucFiltro > 0) {
                    $db   = Database::getInstance()->getConnection();
                    $stmt = $db->prepare(
                        'SELECT * FROM v_stock_sucursal WHERE id_sucursal = ? ORDER BY producto'
                    );
                    $stmt->execute([$idSucFiltro]);
                    $stockSucursal = $stmt->fetchAll();
                }
            } catch (\Throwable) {}
        }

        $flash = getFlash();
        require_once __DIR__ . '/../views/reportes/stock.php';
    }

    // ── MOVIMIENTOS ───────────────────────────────────────────

    public function movimientos(): void
    {
        $db      = Database::getInstance()->getConnection();
        $desde   = trim($_GET['desde']        ?? '');
        $hasta   = trim($_GET['hasta']        ?? '');
        $tipo    = trim($_GET['tipo']         ?? '');
        $idProd  = (int)($_GET['id_producto'] ?? 0);
        $page    = max(1, (int)($_GET['p']    ?? 1));
        $perPage = 15;

        // Filtro de sucursal:
        // - ADMIN: puede elegir cualquier sucursal en GET, o ver todas (null)
        // - Otros: forzado a su sucursal
        $restriccion = $this->sucursalRestriccion();
        $idSucFiltro = hasRole('ADMIN')
            ? (int)($_GET['id_sucursal'] ?? 0)
            : ($restriccion ?? 0);

        $where  = ['1=1'];
        $params = [];

        if ($desde !== '') { $where[] = 'fecha >= ?'; $params[] = $desde; }
        if ($hasta !== '') { $where[] = 'fecha <= ?'; $params[] = $hasta; }
        if (in_array($tipo, ['ENTRADA', 'SALIDA'], true)) {
            $where[] = 'tipo = ?'; $params[] = $tipo;
        }
        if ($idProd > 0) {
            $where[] = 'codigo = (SELECT codigo FROM producto WHERE id_producto = ?)';
            $params[] = $idProd;
        }

        // Aplicar restricción de sucursal
        if ($idSucFiltro > 0) {
            $where[] = 'id_sucursal = ?';
            $params[] = $idSucFiltro;
        } elseif ($restriccion !== null) {
            // No-ADMIN sin sucursal asignada: mostrar todo (poco probable)
            $where[] = 'id_sucursal = ?';
            $params[] = $restriccion;
        }

        $whereSql = implode(' AND ', $where);

        try {
            $stmtCnt = $db->prepare("SELECT COUNT(*) FROM v_movimientos WHERE {$whereSql}");
            $stmtCnt->execute($params);
            $total = (int)$stmtCnt->fetchColumn();
        } catch (\Throwable) {
            $total = 0;
        }

        $totalPages = (int)ceil($total / $perPage);
        $offset     = ($page - 1) * $perPage;

        $movimientos = [];
        try {
            $stmtData = $db->prepare(
                "SELECT * FROM v_movimientos WHERE {$whereSql}
                 ORDER BY fecha DESC, creado_en DESC LIMIT ? OFFSET ?"
            );
            $stmtData->execute(array_merge($params, [$perPage, $offset]));
            $movimientos = $stmtData->fetchAll();
        } catch (\Throwable) {}

        // Selects de filtro
        $productosSelect = [];
        try {
            $productosSelect = $db->query('SELECT id_producto, codigo, nombre FROM producto WHERE activo = 1 ORDER BY nombre')->fetchAll();
        } catch (\Throwable) {}

        // Lista de sucursales (solo ADMIN puede filtrar por sucursal)
        $sucursales = [];
        if (hasRole('ADMIN') && class_exists('Sucursal')) {
            try {
                $sucursales = (new Sucursal())->getAllForSelect();
            } catch (\Throwable) {}
        }

        $flash = getFlash();
        require_once __DIR__ . '/../views/reportes/movimientos.php';
    }

    // ── MIS VENTAS (VENDEDOR) ─────────────────────────────────

    public function misVentas(): void
    {
        $db      = Database::getInstance()->getConnection();
        $desde   = trim($_GET['desde'] ?? date('Y-m-01'));
        $hasta   = trim($_GET['hasta'] ?? date('Y-m-d'));
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $perPage = 15;

        $params = [$_SESSION['usuario_id'], $desde, $hasta];

        try {
            $stmtCnt = $db->prepare(
                "SELECT COUNT(*) FROM salida_inventario
                 WHERE id_usuario = ? AND fecha BETWEEN ? AND ? AND tipo_salida = 'VENTA'"
            );
            $stmtCnt->execute($params);
            $total = (int)$stmtCnt->fetchColumn();
        } catch (\Throwable) {
            $stmtCnt = $db->prepare(
                'SELECT COUNT(*) FROM salida_inventario WHERE id_usuario = ? AND fecha BETWEEN ? AND ?'
            );
            $stmtCnt->execute($params);
            $total = (int)$stmtCnt->fetchColumn();
        }

        $totalPages = (int)ceil($total / $perPage);
        $offset     = ($page - 1) * $perPage;

        $ventas = [];
        try {
            $stmt = $db->prepare(
                "SELECT s.*, p.codigo, p.nombre AS nombre_producto
                 FROM salida_inventario s
                 JOIN producto p ON p.id_producto = s.id_producto
                 WHERE s.id_usuario = ? AND s.fecha BETWEEN ? AND ? AND s.tipo_salida = 'VENTA'
                 ORDER BY s.fecha DESC, s.creado_en DESC
                 LIMIT ? OFFSET ?"
            );
            $stmt->execute(array_merge($params, [$perPage, $offset]));
            $ventas = $stmt->fetchAll();
        } catch (\Throwable) {
            $stmt = $db->prepare(
                'SELECT s.*, p.codigo, p.nombre AS nombre_producto
                 FROM salida_inventario s
                 JOIN producto p ON p.id_producto = s.id_producto
                 WHERE s.id_usuario = ? AND s.fecha BETWEEN ? AND ?
                 ORDER BY s.fecha DESC LIMIT ? OFFSET ?'
            );
            $stmt->execute(array_merge($params, [$perPage, $offset]));
            $ventas = $stmt->fetchAll();
        }

        // Monto total referencial
        $totalMonto = 0.0;
        try {
            $stmtM = $db->prepare(
                "SELECT SUM(s.cantidad * COALESCE(p.precio_costo, 0))
                 FROM salida_inventario s JOIN producto p ON p.id_producto = s.id_producto
                 WHERE s.id_usuario = ? AND s.fecha BETWEEN ? AND ? AND s.tipo_salida = 'VENTA'"
            );
            $stmtM->execute($params);
            $totalMonto = (float)$stmtM->fetchColumn();
        } catch (\Throwable) {}

        $flash = getFlash();
        require_once __DIR__ . '/../views/reportes/mis_ventas.php';
    }

    // ── EXPORTAR CSV ──────────────────────────────────────────

    public function exportarCSV(): void
    {
        $tipo = in_array($_GET['tipo'] ?? '', ['stock', 'movimientos', 'ventas'])
            ? $_GET['tipo'] : 'stock';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="reporte_' . $tipo . '_' . date('Y-m-d') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $db     = Database::getInstance()->getConnection();
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF"); // BOM UTF-8

        if ($tipo === 'stock') {
            fputcsv($output, ['Código', 'Nombre', 'Categoría', 'Proveedor', 'Stock Total', 'Stock Inicial', 'Stock Mínimo', 'Estado', 'Precio Costo (S/.)']);
            foreach ($this->productoModel->getStockReport() as $p) {
                fputcsv($output, [
                    $p['codigo'], $p['nombre'],
                    $p['nombre_categoria'] ?? '-',
                    $p['nombre_proveedor'] ?? '-',
                    $p['stock_actual'], $p['stock_inicial'] ?? 0, $p['stock_minimo'],
                    $p['estado_stock'],
                    number_format((float)($p['precio_costo'] ?? 0), 2),
                ]);
            }
        } elseif ($tipo === 'ventas') {
            fputcsv($output, ['Fecha', 'Código', 'Producto', 'Cantidad', 'Motivo']);
            try {
                $stmt = $db->prepare(
                    "SELECT s.fecha, p.codigo, p.nombre AS producto, s.cantidad, s.motivo
                     FROM salida_inventario s
                     JOIN producto p ON p.id_producto = s.id_producto
                     WHERE s.id_usuario = ? AND s.fecha >= DATE_FORMAT(CURDATE(),'%Y-%m-01')
                       AND s.tipo_salida = 'VENTA'
                     ORDER BY s.fecha DESC"
                );
                $stmt->execute([$_SESSION['usuario_id']]);
            } catch (\Throwable) {
                $stmt = $db->prepare(
                    "SELECT s.fecha, p.codigo, p.nombre AS producto, s.cantidad, s.motivo
                     FROM salida_inventario s
                     JOIN producto p ON p.id_producto = s.id_producto
                     WHERE s.id_usuario = ? AND s.fecha >= DATE_FORMAT(CURDATE(),'%Y-%m-01')
                     ORDER BY s.fecha DESC"
                );
                $stmt->execute([$_SESSION['usuario_id']]);
            }
            while ($row = $stmt->fetch()) {
                fputcsv($output, [$row['fecha'], $row['codigo'], $row['producto'], $row['cantidad'], $row['motivo'] ?? '']);
            }
        } else {
            // Movimientos: ADMIN ve todos, otros solo su sucursal
            $restriccion = $this->sucursalRestriccion();
            $whereExtra  = $restriccion ? " AND id_sucursal = {$restriccion}" : '';
            fputcsv($output, ['Tipo', 'Detalle', 'Fecha', 'Código', 'Producto', 'Cantidad', 'Usuario', 'Sucursal']);
            try {
                $stmt = $db->query("SELECT * FROM v_movimientos WHERE 1=1{$whereExtra} ORDER BY fecha DESC, creado_en DESC");
                while ($row = $stmt->fetch()) {
                    fputcsv($output, [
                        $row['tipo'], $row['tipo_detalle'] ?? $row['tipo'],
                        $row['fecha'], $row['codigo'],
                        $row['producto'], $row['cantidad'],
                        $row['usuario'] . ' ' . $row['apellido'],
                        $row['sucursal'] ?? '-',
                    ]);
                }
            } catch (\Throwable) {}
        }

        fclose($output);
        exit;
    }
}
