<?php
/**
 * Controlador del Dashboard
 * Diseñado para funcionar incluso si las migraciones no han sido ejecutadas.
 * Cada query opcional tiene su propio try-catch.
 */
class DashboardController
{
    private Producto          $productoModel;
    private EntradaInventario $entradaModel;
    private SalidaInventario  $salidaModel;

    public function __construct()
    {
        $this->productoModel = new Producto();
        $this->entradaModel  = new EntradaInventario();
        $this->salidaModel   = new SalidaInventario();
    }

    public function index(): void
    {
        $db = Database::getInstance()->getConnection();

        // ADMIN: sin restricción de sucursal (id_sucursal = null → ve todo)
        // Otros: filtran a su propia sucursal
        $idSucursal = hasRole('ADMIN') ? null : ($_SESSION['id_sucursal'] ?? null);

        // ── KPIs BÁSICOS (no dependen de migraciones) ────────
        $totalProductos   = $this->productoModel->countAll();
        $bajoStock        = $this->productoModel->getBajoStock();
        $cantBajoStock    = count($bajoStock);
        $cantNivelInicial = $this->productoModel->getEnNivelInicialCount();
        $valorInventario  = $this->productoModel->getValorTotal();

        // Entradas/salidas hoy (tolerante a falta de id_sucursal)
        try {
            $entradasHoy = $this->entradaModel->countHoy($idSucursal);
            $salidasHoy  = $this->salidaModel->countHoy($idSucursal);
        } catch (\Throwable) {
            $entradasHoy = (int)$db->query('SELECT COUNT(*) FROM entrada_inventario WHERE fecha = CURDATE()')->fetchColumn();
            $salidasHoy  = (int)$db->query('SELECT COUNT(*) FROM salida_inventario  WHERE fecha = CURDATE()')->fetchColumn();
        }

        // ── ÚLTIMOS MOVIMIENTOS (v_movimientos puede tener distintas versiones) ──
        $ultimosMovimientos = [];
        try {
            $stmt = $db->query(
                'SELECT * FROM v_movimientos ORDER BY creado_en DESC, fecha DESC LIMIT 10'
            );
            $ultimosMovimientos = $stmt->fetchAll();
        } catch (\Throwable) {
            // v_movimientos no disponible o columnas distintas — intentar fallback simple
            try {
                $stmt = $db->query(
                    "SELECT 'ENTRADA' AS tipo, fecha, cantidad,
                            (SELECT nombre FROM producto WHERE id_producto = e.id_producto) AS producto,
                            (SELECT codigo FROM producto WHERE id_producto = e.id_producto) AS codigo,
                            '' AS tipo_detalle, '' AS sucursal,
                            (SELECT nombre FROM usuario WHERE id_usuario = e.id_usuario) AS usuario,
                            (SELECT apellido FROM usuario WHERE id_usuario = e.id_usuario) AS apellido
                     FROM entrada_inventario e
                     ORDER BY creado_en DESC LIMIT 5"
                );
                $ultimosMovimientos = $stmt->fetchAll();
            } catch (\Throwable) {
                $ultimosMovimientos = [];
            }
        }

        // ── CHART: movimientos 7 días ────────────────────────
        $chartLabels   = [];
        $chartEntradas = [];
        $chartSalidas  = [];
        try {
            $stmt = $db->query(
                "SELECT
                   DATE_FORMAT(fecha,'%d/%m') AS dia,
                   SUM(CASE WHEN tipo='ENTRADA' THEN cantidad ELSE 0 END) AS entradas,
                   SUM(CASE WHEN tipo='SALIDA'  THEN cantidad ELSE 0 END) AS salidas
                 FROM v_movimientos
                 WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                 GROUP BY fecha
                 ORDER BY fecha ASC"
            );
            $movSemana     = $stmt->fetchAll();
            $chartLabels   = array_column($movSemana, 'dia');
            $chartEntradas = array_map('intval', array_column($movSemana, 'entradas'));
            $chartSalidas  = array_map('intval', array_column($movSemana, 'salidas'));
        } catch (\Throwable) {
            // v_movimientos no disponible — gráfica vacía
        }

        // ── CHART: estado del stock (donut) ──────────────────
        $stockStatus = ['normal' => 0, 'bajo' => 0, 'critico' => 0];
        try {
            $row = $db->query(
                "SELECT
                   COUNT(CASE WHEN stock_actual = 0                                     THEN 1 END) AS critico,
                   COUNT(CASE WHEN stock_actual > 0 AND stock_actual < stock_minimo     THEN 1 END) AS bajo,
                   COUNT(CASE WHEN stock_actual >= stock_minimo                         THEN 1 END) AS normal
                 FROM producto WHERE activo = 1"
            )->fetch();
            $stockStatus = $row ?: $stockStatus;
        } catch (\Throwable) {}

        // ── TOP 5 PRODUCTOS MÁS VENDIDOS ─────────────────────
        // tipo_salida solo existe si migration_sucursal.sql fue ejecutado
        $topVentas = [];
        try {
            $stmt = $db->query(
                "SELECT p.codigo, p.nombre, SUM(s.cantidad) AS total_vendido
                 FROM salida_inventario s
                 JOIN producto p ON p.id_producto = s.id_producto
                 WHERE s.fecha >= DATE_FORMAT(CURDATE(),'%Y-%m-01')
                   AND s.tipo_salida = 'VENTA'
                 GROUP BY s.id_producto
                 ORDER BY total_vendido DESC
                 LIMIT 5"
            );
            $topVentas = $stmt->fetchAll();
        } catch (\Throwable) {
            // Fallback sin filtro de tipo_salida (si columna no existe)
            try {
                $stmt = $db->query(
                    "SELECT p.codigo, p.nombre, SUM(s.cantidad) AS total_vendido
                     FROM salida_inventario s
                     JOIN producto p ON p.id_producto = s.id_producto
                     WHERE s.fecha >= DATE_FORMAT(CURDATE(),'%Y-%m-01')
                     GROUP BY s.id_producto
                     ORDER BY total_vendido DESC
                     LIMIT 5"
                );
                $topVentas = $stmt->fetchAll();
            } catch (\Throwable) {}
        }

        // ── ÓRDENES PENDIENTES (solo si módulo existe) ────────
        $ocPendientes = 0;
        try {
            $ocPendientes = (int)$db->query(
                "SELECT COUNT(*) FROM orden_compra WHERE estado IN ('BORRADOR','ENVIADA')"
            )->fetchColumn();
        } catch (\Throwable) {}

        $flash = getFlash();
        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
