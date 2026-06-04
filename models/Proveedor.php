<?php
/**
 * Modelo de Proveedores
 */
class Proveedor
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** @return array<int,array<string,mixed>> */
    public function getAll(int $page = 1, int $perPage = 0): array
    {
        $sql = 'SELECT p.*,
                       COUNT(pr.id_producto) AS total_productos
                FROM proveedor p
                LEFT JOIN producto pr ON pr.id_proveedor = p.id_proveedor AND pr.activo = 1
                WHERE p.activo = 1
                GROUP BY p.id_proveedor
                ORDER BY p.nombre';

        if ($perPage > 0) {
            $offset = ($page - 1) * $perPage;
            $sql   .= " LIMIT {$perPage} OFFSET {$offset}";
        }

        return $this->db->query($sql)->fetchAll();
    }

    public function countAll(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM proveedor WHERE activo = 1')->fetchColumn();
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM proveedor WHERE id_proveedor = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByRuc(string $ruc, ?int $excludeId = null): ?array
    {
        $sql    = 'SELECT * FROM proveedor WHERE ruc = ?';
        $params = [trim($ruc)];
        if ($excludeId !== null) {
            $sql    .= ' AND id_proveedor != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        if ($this->findByRuc($data['ruc'] ?? '')) {
            throw new AppException('El RUC "' . e($data['ruc']) . '" ya está registrado.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO proveedor (nombre, ruc, telefono, correo, direccion)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($data['nombre']),
            trim($data['ruc']),
            trim($data['telefono'] ?? ''),
            strtolower(trim($data['correo'] ?? '')),
            trim($data['direccion'] ?? ''),
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): bool
    {
        if ($this->findByRuc($data['ruc'] ?? '', $id)) {
            throw new AppException('El RUC ya está registrado en otro proveedor.');
        }

        $stmt = $this->db->prepare(
            'UPDATE proveedor
             SET nombre = ?, ruc = ?, telefono = ?, correo = ?, direccion = ?
             WHERE id_proveedor = ?'
        );
        return $stmt->execute([
            trim($data['nombre']),
            trim($data['ruc']),
            trim($data['telefono'] ?? ''),
            strtolower(trim($data['correo'] ?? '')),
            trim($data['direccion'] ?? ''),
            $id,
        ]);
    }

    public function deactivate(int $id): bool
    {
        return $this->db->prepare(
            'UPDATE proveedor SET activo = 0 WHERE id_proveedor = ?'
        )->execute([$id]);
    }

    /** @return array<int,array<string,mixed>> */
    public function getAllForSelect(): array
    {
        return $this->db->query(
            'SELECT id_proveedor, nombre, ruc FROM proveedor WHERE activo = 1 ORDER BY nombre'
        )->fetchAll();
    }
}
