<?php
/**
 * Modelo de Productos (con soporte de categorías)
 */
class Producto
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** @return array<int,array<string,mixed>> */
    public function getAll(int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt   = $this->db->prepare(
            'SELECT p.*,
                    pr.nombre AS nombre_proveedor,
                    c.nombre  AS nombre_categoria
             FROM producto p
             LEFT JOIN proveedor pr ON pr.id_proveedor = p.id_proveedor
             LEFT JOIN categoria c  ON c.id_categoria  = p.id_categoria
             WHERE p.activo = 1
             ORDER BY p.nombre
             LIMIT ? OFFSET ?'
        );
        $stmt->execute([$perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM producto WHERE activo = 1')->fetchColumn();
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    pr.nombre AS nombre_proveedor,
                    c.nombre  AS nombre_categoria
             FROM producto p
             LEFT JOIN proveedor pr ON pr.id_proveedor = p.id_proveedor
             LEFT JOIN categoria c  ON c.id_categoria  = p.id_categoria
             WHERE p.id_producto = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string,mixed>|null */
    public function findByCodigo(string $codigo, ?int $excludeId = null): ?array
    {
        $sql    = 'SELECT * FROM producto WHERE codigo = ?';
        $params = [trim($codigo)];
        if ($excludeId !== null) {
            $sql    .= ' AND id_producto != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        if ($this->findByCodigo($data['codigo'] ?? '')) {
            throw new AppException('El código "' . e($data['codigo']) . '" ya está en uso. (RN-01)');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO producto
               (codigo, nombre, descripcion, stock_actual, stock_minimo,
                precio_costo, id_proveedor, id_categoria)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($data['codigo']),
            trim($data['nombre']),
            trim($data['descripcion'] ?? ''),
            max(0, (int)($data['stock_actual'] ?? 0)),
            max(0, (int)($data['stock_minimo'] ?? 0)),
            !empty($data['precio_costo'])  ? (float)$data['precio_costo']      : null,
            !empty($data['id_proveedor'])  ? (int)$data['id_proveedor']        : null,
            !empty($data['id_categoria'])  ? (int)$data['id_categoria']        : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): bool
    {
        if ($this->findByCodigo($data['codigo'] ?? '', $id)) {
            throw new AppException('El código "' . e($data['codigo']) . '" ya está en uso. (RN-01)');
        }

        $stmt = $this->db->prepare(
            'UPDATE producto
             SET codigo = ?, nombre = ?, descripcion = ?, stock_minimo = ?,
                 precio_costo = ?, id_proveedor = ?, id_categoria = ?
             WHERE id_producto = ?'
        );
        return $stmt->execute([
            trim($data['codigo']),
            trim($data['nombre']),
            trim($data['descripcion'] ?? ''),
            max(0, (int)($data['stock_minimo'] ?? 0)),
            !empty($data['precio_costo'])  ? (float)$data['precio_costo'] : null,
            !empty($data['id_proveedor'])  ? (int)$data['id_proveedor']   : null,
            !empty($data['id_categoria'])  ? (int)$data['id_categoria']   : null,
            $id,
        ]);
    }

    /** @return array<int,array<string,mixed>> */
    public function search(string $q): array
    {
        $like = '%' . $q . '%';
        $stmt = $this->db->prepare(
            'SELECT p.*, pr.nombre AS nombre_proveedor, c.nombre AS nombre_categoria
             FROM producto p
             LEFT JOIN proveedor pr ON pr.id_proveedor = p.id_proveedor
             LEFT JOIN categoria c  ON c.id_categoria  = p.id_categoria
             WHERE p.activo = 1 AND (p.nombre LIKE ? OR p.codigo LIKE ?)
             ORDER BY p.nombre LIMIT 50'
        );
        $stmt->execute([$like, $like]);
        return $stmt->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public function getBajoStock(): array
    {
        $stmt = $this->db->query(
            'SELECT p.*, pr.nombre AS nombre_proveedor, c.nombre AS nombre_categoria
             FROM producto p
             LEFT JOIN proveedor pr ON pr.id_proveedor = p.id_proveedor
             LEFT JOIN categoria c  ON c.id_categoria  = p.id_categoria
             WHERE p.activo = 1 AND p.stock_actual < p.stock_minimo
             ORDER BY (p.stock_actual - p.stock_minimo) ASC'
        );
        return $stmt->fetchAll();
    }

    public function getBajoStockCount(): int
    {
        return (int)$this->db->query(
            'SELECT COUNT(*) FROM producto WHERE activo = 1 AND stock_actual < stock_minimo'
        )->fetchColumn();
    }

    public function deactivate(int $id): bool
    {
        return $this->db->prepare(
            'UPDATE producto SET activo = 0 WHERE id_producto = ?'
        )->execute([$id]);
    }

    /** @return array<int,array<string,mixed>> */
    public function getAllForSelect(): array
    {
        return $this->db->query(
            'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo
             FROM producto WHERE activo = 1 ORDER BY nombre'
        )->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public function getStockReport(string $filtro = '', int $idCategoria = 0): array
    {
        $where  = ['p.activo = 1'];
        $params = [];

        if ($filtro !== '') {
            $where[]  = '(p.nombre LIKE ? OR p.codigo LIKE ?)';
            $params[] = '%' . $filtro . '%';
            $params[] = '%' . $filtro . '%';
        }
        if ($idCategoria > 0) {
            $where[]  = 'p.id_categoria = ?';
            $params[] = $idCategoria;
        }

        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT p.*,
                    pr.nombre AS nombre_proveedor,
                    c.nombre  AS nombre_categoria,
                    CASE
                      WHEN p.stock_actual = 0                      THEN 'CRITICO'
                      WHEN p.stock_actual < p.stock_minimo         THEN 'BAJO'
                      ELSE 'NORMAL'
                    END AS estado_stock
             FROM producto p
             LEFT JOIN proveedor pr ON pr.id_proveedor = p.id_proveedor
             LEFT JOIN categoria c  ON c.id_categoria  = p.id_categoria
             WHERE {$whereSql}
             ORDER BY FIELD(
               CASE WHEN p.stock_actual = 0 THEN 'CRITICO' WHEN p.stock_actual < p.stock_minimo THEN 'BAJO' ELSE 'NORMAL' END,
               'CRITICO','BAJO','NORMAL'
             ), p.nombre"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Movimientos cronológicos de un producto (para Kardex)
     *
     * @return array<int,array<string,mixed>>
     */
    public function getMovimientos(int $idProducto): array
    {
        $stmt = $this->db->prepare(
            "SELECT 'ENTRADA' AS tipo, e.fecha, e.cantidad, e.observacion AS detalle,
                    CONCAT(u.nombre,' ',u.apellido) AS usuario, s.nombre AS sucursal,
                    e.creado_en
             FROM entrada_inventario e
             JOIN usuario u ON u.id_usuario = e.id_usuario
             LEFT JOIN sucursal s ON s.id_sucursal = e.id_sucursal
             WHERE e.id_producto = ?
             UNION ALL
             SELECT 'SALIDA', sa.fecha, sa.cantidad, CONCAT(sa.tipo_salida,': ',COALESCE(sa.motivo,'')),
                    CONCAT(u.nombre,' ',u.apellido), s.nombre,
                    sa.creado_en
             FROM salida_inventario sa
             JOIN usuario u ON u.id_usuario = sa.id_usuario
             LEFT JOIN sucursal s ON s.id_sucursal = sa.id_sucursal
             WHERE sa.id_producto = ?
             ORDER BY fecha ASC, creado_en ASC"
        );
        $stmt->execute([$idProducto, $idProducto]);
        return $stmt->fetchAll();
    }

    /** Valor total del inventario */
    public function getValorTotal(): float
    {
        return (float)$this->db->query(
            'SELECT COALESCE(SUM(stock_actual * precio_costo), 0)
             FROM producto WHERE activo = 1 AND precio_costo IS NOT NULL'
        )->fetchColumn();
    }

    /**
     * Importar productos desde array CSV (retorna estadísticas)
     *
     * @param array<int,array<string,string>> $filas
     * @return array{importados:int,omitidos:int,errores:string[]}
     */
    public function importarCSV(array $filas): array
    {
        $stats = ['importados' => 0, 'omitidos' => 0, 'errores' => []];

        foreach ($filas as $i => $fila) {
            $linea = $i + 2; // línea 1 = encabezado
            $codigo = trim($fila['codigo'] ?? '');
            if ($codigo === '') {
                $stats['errores'][] = "Línea {$linea}: código vacío.";
                continue;
            }
            if ($this->findByCodigo($codigo)) {
                $stats['omitidos']++;
                $stats['errores'][] = "Línea {$linea}: código '{$codigo}' ya existe, omitido.";
                continue;
            }
            try {
                $this->create([
                    'codigo'      => $codigo,
                    'nombre'      => $fila['nombre']      ?? $codigo,
                    'descripcion' => $fila['descripcion'] ?? '',
                    'stock_actual'=> $fila['stock_actual'] ?? 0,
                    'stock_minimo'=> $fila['stock_minimo'] ?? 0,
                    'precio_costo'=> $fila['precio_costo'] ?? null,
                    'id_proveedor'=> $fila['id_proveedor'] ?? null,
                    'id_categoria'=> $fila['id_categoria'] ?? null,
                ]);
                $stats['importados']++;
            } catch (\Exception $e) {
                $stats['errores'][] = "Línea {$linea}: " . $e->getMessage();
            }
        }

        return $stats;
    }
}
