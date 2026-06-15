<?php
/**
 * Modelo de Entradas de Inventario
 * Compatible con el schema básico (sin migration_sucursal.sql)
 * y con el schema completo (con id_sucursal).
 */
class EntradaInventario
{
    private PDO $db;

    /** Motivos de ingreso disponibles (ENUM motivo_ingreso) */
    public const MOTIVOS = [
        'COMPRA'             => 'Compra a proveedor',
        'INVENTARIO_INICIAL' => 'Inventario inicial',
        'AJUSTE_INVENTARIO'  => 'Ajuste por inventario físico',
        'DEVOLUCION_CLIENTE' => 'Devolución de cliente',
        'TRANSFERENCIA'      => 'Transferencia entre almacenes',
        'OTRO'               => 'Otro',
    ];

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** Verificar si la columna id_sucursal existe en la tabla */
    private function tieneIdSucursal(): bool
    {
        try {
            $this->db->query('SELECT id_sucursal FROM entrada_inventario LIMIT 0');
            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    /** Verificar si la columna motivo_ingreso existe en la tabla */
    private function tieneMotivoIngreso(): bool
    {
        try {
            $this->db->query('SELECT motivo_ingreso FROM entrada_inventario LIMIT 0');
            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    /**
     * Registrar entrada de inventario.
     * El trigger trg_entrada_stock actualiza stock_actual.
     * RN-03: fecha obligatoria y válida.
     *
     * @param array<string,mixed> $data
     * @throws AppException para errores de negocio
     */
    public function create(array $data): int
    {
        // RN-03
        $fecha = trim($data['fecha'] ?? '');
        if ($fecha === '' || !strtotime($fecha)) {
            throw new AppException('La fecha de entrada es obligatoria y debe ser válida. (RN-03)');
        }

        $cantidad = (int)($data['cantidad'] ?? 0);
        if ($cantidad <= 0) {
            throw new AppException('La cantidad debe ser mayor a cero.');
        }

        if (empty($data['id_producto'])) {
            throw new AppException('Debe seleccionar un producto.');
        }

        $motivo = strtoupper(trim($data['motivo_ingreso'] ?? 'COMPRA'));
        if (!array_key_exists($motivo, self::MOTIVOS)) {
            $motivo = 'COMPRA';
        }

        $cols  = ['fecha', 'cantidad', 'observacion', 'id_producto', 'id_usuario'];
        $vals  = [$fecha, $cantidad, trim($data['observacion'] ?? ''), (int)$data['id_producto'], (int)$data['id_usuario']];
        $marks = ['?', '?', '?', '?', '?'];

        if ($this->tieneMotivoIngreso()) {
            $cols[]  = 'motivo_ingreso';
            $vals[]  = $motivo;
            $marks[] = '?';
        }
        if ($this->tieneIdSucursal() && !empty($data['id_sucursal'])) {
            $cols[]  = 'id_sucursal';
            $vals[]  = (int)$data['id_sucursal'];
            $marks[] = '?';
        }

        $sql = 'INSERT INTO entrada_inventario (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $marks) . ')';
        $this->db->prepare($sql)->execute($vals);

        return (int)$this->db->lastInsertId();
    }

    /**
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function getAll(array $filtros = []): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['desde']))       { $where[] = 'e.fecha >= ?';       $params[] = $filtros['desde']; }
        if (!empty($filtros['hasta']))       { $where[] = 'e.fecha <= ?';       $params[] = $filtros['hasta']; }
        if (!empty($filtros['id_producto'])) { $where[] = 'e.id_producto = ?';  $params[] = (int)$filtros['id_producto']; }
        if (!empty($filtros['id_sucursal']) && $this->tieneIdSucursal()) {
            $where[] = 'e.id_sucursal = ?'; $params[] = (int)$filtros['id_sucursal'];
        }

        $haySuc  = $this->tieneIdSucursal();
        $sucJoin = $haySuc ? 'LEFT JOIN sucursal s ON s.id_sucursal = e.id_sucursal' : '';
        $sucSel  = $haySuc ? ', s.nombre AS sucursal_nombre' : ', NULL AS sucursal_nombre';

        $sql = "SELECT e.*, p.codigo, p.nombre AS nombre_producto,
                       CONCAT(u.nombre,' ',u.apellido) AS nombre_usuario{$sucSel}
                FROM entrada_inventario e
                JOIN producto p ON p.id_producto = e.id_producto
                JOIN usuario  u ON u.id_usuario  = e.id_usuario
                {$sucJoin}
                WHERE " . implode(' AND ', $where) . '
                ORDER BY e.fecha DESC, e.creado_en DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT e.*, p.codigo, p.nombre AS nombre_producto,
                    CONCAT(u.nombre," ",u.apellido) AS nombre_usuario
             FROM entrada_inventario e
             JOIN producto p ON p.id_producto = e.id_producto
             JOIN usuario  u ON u.id_usuario  = e.id_usuario
             WHERE e.id_entrada = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function countHoy(?int $idSucursal = null): int
    {
        $haySuc = $this->tieneIdSucursal();
        if ($haySuc && $idSucursal) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM entrada_inventario WHERE fecha = CURDATE() AND id_sucursal = ?'
            );
            $stmt->execute([$idSucursal]);
        } else {
            $stmt = $this->db->query('SELECT COUNT(*) FROM entrada_inventario WHERE fecha = CURDATE()');
        }
        return (int)$stmt->fetchColumn();
    }
}
