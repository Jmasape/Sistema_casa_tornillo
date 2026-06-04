<?php
/**
 * Modelo de Sucursales
 */
class Sucursal
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Listar todas las sucursales activas
     *
     * @return array<int,array<string,mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT s.*,
                    COUNT(DISTINCT u.id_usuario) AS total_usuarios
             FROM sucursal s
             LEFT JOIN usuario u ON u.id_sucursal = s.id_sucursal AND u.activo = 1
             WHERE s.activo = 1
             GROUP BY s.id_sucursal
             ORDER BY s.ciudad, s.nombre'
        );
        return $stmt->fetchAll();
    }

    /**
     * Buscar sucursal por ID
     *
     * @return array<string,mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM sucursal WHERE id_sucursal = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Crear nueva sucursal
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO sucursal (nombre, ciudad, direccion, telefono, correo)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($data['nombre']),
            trim($data['ciudad']),
            trim($data['direccion'] ?? ''),
            trim($data['telefono']  ?? ''),
            trim($data['correo']    ?? ''),
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Actualizar sucursal
     *
     * @param array<string,mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE sucursal
             SET nombre = ?, ciudad = ?, direccion = ?, telefono = ?, correo = ?
             WHERE id_sucursal = ?'
        );
        return $stmt->execute([
            trim($data['nombre']),
            trim($data['ciudad']),
            trim($data['direccion'] ?? ''),
            trim($data['telefono']  ?? ''),
            trim($data['correo']    ?? ''),
            $id,
        ]);
    }

    /**
     * Lista simplificada para selects
     *
     * @return array<int,array<string,mixed>>
     */
    public function getAllForSelect(): array
    {
        $stmt = $this->db->query(
            'SELECT id_sucursal, nombre, ciudad FROM sucursal WHERE activo = 1 ORDER BY ciudad, nombre'
        );
        return $stmt->fetchAll();
    }

    /**
     * Obtener stock por sucursal para un producto
     *
     * @return array<int,array<string,mixed>>
     */
    public function getStockProducto(int $idProducto): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM v_stock_sucursal WHERE id_producto = ? ORDER BY sucursal'
        );
        $stmt->execute([$idProducto]);
        return $stmt->fetchAll();
    }

    /**
     * Reporte de stock de TODOS los productos por sucursal
     *
     * @return array<int,array<string,mixed>>
     */
    public function getStockReport(?int $idSucursal = null): array
    {
        $where  = '1=1';
        $params = [];
        if ($idSucursal) {
            $where  = 'id_sucursal = ?';
            $params = [$idSucursal];
        }
        $stmt = $this->db->prepare(
            "SELECT * FROM v_stock_sucursal WHERE {$where} ORDER BY sucursal, producto"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
