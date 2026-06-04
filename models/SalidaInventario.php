<?php
/**
 * Modelo de Salidas de Inventario
 * Compatible con schema básico (antes de migration_sucursal.sql)
 * y con el schema completo (con tipo_salida e id_sucursal).
 */
class SalidaInventario
{
    private PDO $db;

    public const TIPOS         = ['VENTA', 'TRASLADO', 'MERMA', 'AJUSTE', 'OTRO'];
    public const TIPOS_VENDEDOR = ['VENTA'];

    /** Indica si la columna tipo_salida existe en la tabla */
    private ?bool $tieneTipoSalida = null;
    private ?bool $tieneIdSucursal = null;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** Verificar si la columna tipo_salida existe (caché por instancia) */
    private function columnaExiste(string $columna): bool
    {
        try {
            $this->db->query("SELECT {$columna} FROM salida_inventario LIMIT 0");
            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    /**
     * Registrar salida de inventario.
     * RN-02: verifica stock antes del INSERT.
     * RN-03: fecha obligatoria.
     *
     * @param array<string,mixed> $data
     * @throws AppException para errores de negocio
     */
    public function create(array $data): int
    {
        // RN-03
        $fecha = trim($data['fecha'] ?? '');
        if ($fecha === '' || !strtotime($fecha)) {
            throw new AppException('La fecha de salida es obligatoria y debe ser válida. (RN-03)');
        }

        $cantidad = (int)($data['cantidad'] ?? 0);
        if ($cantidad <= 0) {
            throw new AppException('La cantidad debe ser mayor a cero.');
        }

        if (empty($data['id_producto'])) {
            throw new AppException('Debe seleccionar un producto.');
        }

        $tipoSalida = strtoupper(trim($data['tipo_salida'] ?? 'VENTA'));
        if (!in_array($tipoSalida, self::TIPOS, true)) {
            $tipoSalida = 'VENTA';
        }

        // RN-02: verificar stock antes del INSERT
        $stmtStock = $this->db->prepare(
            'SELECT stock_actual, nombre FROM producto WHERE id_producto = ?'
        );
        $stmtStock->execute([(int)$data['id_producto']]);
        $prod = $stmtStock->fetch();

        if ($prod && (int)$prod['stock_actual'] < $cantidad) {
            throw new AppException(sprintf(
                'Stock insuficiente para "%s". Disponible: %d unidades, Solicitado: %d unidades. (RN-02)',
                $prod['nombre'],
                $prod['stock_actual'],
                $cantidad
            ));
        }

        // Construir INSERT según columnas disponibles
        $hayTipo  = $this->columnaExiste('tipo_salida');
        $haySuc   = $this->columnaExiste('id_sucursal');

        $cols   = ['fecha', 'cantidad', 'motivo', 'id_producto', 'id_usuario'];
        $vals   = [$fecha, $cantidad, trim($data['motivo'] ?? ''), (int)$data['id_producto'], (int)$data['id_usuario']];
        $marks  = ['?', '?', '?', '?', '?'];

        if ($hayTipo) {
            $cols[]  = 'tipo_salida';
            $vals[]  = $tipoSalida;
            $marks[] = '?';
        }
        if ($haySuc && !empty($data['id_sucursal'])) {
            $cols[]  = 'id_sucursal';
            $vals[]  = (int)$data['id_sucursal'];
            $marks[] = '?';
        }

        $sql = 'INSERT INTO salida_inventario (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $marks) . ')';

        try {
            $this->db->prepare($sql)->execute($vals);
            return (int)$this->db->lastInsertId();
        } catch (\PDOException $e) {
            if ($e->getCode() === '45000' || str_contains($e->getMessage(), 'Stock insuficiente')) {
                throw new AppException('Stock insuficiente detectado por el sistema. (RN-02)', 0, $e);
            }
            throw $e;
        }
    }

    /**
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function getAll(array $filtros = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['desde'])) { $where[] = 's.fecha >= ?'; $params[] = $filtros['desde']; }
        if (!empty($filtros['hasta'])) { $where[] = 's.fecha <= ?'; $params[] = $filtros['hasta']; }
        if (!empty($filtros['id_producto'])) { $where[] = 's.id_producto = ?'; $params[] = (int)$filtros['id_producto']; }

        // Columnas opcionales según migraciones
        $haySuc  = $this->columnaExiste('id_sucursal');
        $hayTipo = $this->columnaExiste('tipo_salida');

        if ($haySuc && !empty($filtros['id_sucursal'])) {
            $where[] = 's.id_sucursal = ?'; $params[] = (int)$filtros['id_sucursal'];
        }
        if ($hayTipo && !empty($filtros['tipo_salida']) && in_array($filtros['tipo_salida'], self::TIPOS, true)) {
            $where[] = 's.tipo_salida = ?'; $params[] = $filtros['tipo_salida'];
        }

        $sucJoin  = $haySuc  ? 'LEFT JOIN sucursal su ON su.id_sucursal = s.id_sucursal' : '';
        $sucSel   = $haySuc  ? ', su.nombre AS sucursal_nombre' : ', NULL AS sucursal_nombre';
        $tipoSel  = $hayTipo ? ', s.tipo_salida' : ', "VENTA" AS tipo_salida';

        $sql = "SELECT s.*, p.codigo, p.nombre AS nombre_producto,
                       CONCAT(u.nombre,' ',u.apellido) AS nombre_usuario
                       {$tipoSel}{$sucSel}
                FROM salida_inventario s
                JOIN producto p ON p.id_producto = s.id_producto
                JOIN usuario  u ON u.id_usuario  = s.id_usuario
                {$sucJoin}
                WHERE " . implode(' AND ', $where) . '
                ORDER BY s.fecha DESC, s.creado_en DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, p.codigo, p.nombre AS nombre_producto,
                    CONCAT(u.nombre," ",u.apellido) AS nombre_usuario
             FROM salida_inventario s
             JOIN producto p ON p.id_producto = s.id_producto
             JOIN usuario  u ON u.id_usuario  = s.id_usuario
             WHERE s.id_salida = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function countHoy(?int $idSucursal = null): int
    {
        $haySuc = $this->columnaExiste('id_sucursal');
        if ($haySuc && $idSucursal) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM salida_inventario WHERE fecha = CURDATE() AND id_sucursal = ?');
            $stmt->execute([$idSucursal]);
        } else {
            $stmt = $this->db->query('SELECT COUNT(*) FROM salida_inventario WHERE fecha = CURDATE()');
        }
        return (int)$stmt->fetchColumn();
    }

    public function countVentasUsuarioHoy(int $idUsuario): int
    {
        $hayTipo = $this->columnaExiste('tipo_salida');
        if ($hayTipo) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM salida_inventario WHERE fecha = CURDATE() AND id_usuario = ? AND tipo_salida = 'VENTA'");
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM salida_inventario WHERE fecha = CURDATE() AND id_usuario = ?');
        }
        $stmt->execute([$idUsuario]);
        return (int)$stmt->fetchColumn();
    }
}
