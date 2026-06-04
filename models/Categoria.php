<?php
/**
 * Modelo de Categorías de Productos
 */
class Categoria
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** @return array<int,array<string,mixed>> */
    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT c.*,
                    COUNT(p.id_producto) AS total_productos
             FROM categoria c
             LEFT JOIN producto p ON p.id_categoria = c.id_categoria AND p.activo = 1
             WHERE c.activo = 1
             GROUP BY c.id_categoria
             ORDER BY c.nombre'
        );
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM categoria WHERE id_categoria = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<int,array<string,mixed>> */
    public function getAllForSelect(): array
    {
        $stmt = $this->db->query(
            'SELECT id_categoria, nombre FROM categoria WHERE activo = 1 ORDER BY nombre'
        );
        return $stmt->fetchAll();
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categoria (nombre, descripcion) VALUES (?, ?)'
        );
        $stmt->execute([trim($data['nombre']), trim($data['descripcion'] ?? '')]);
        return (int)$this->db->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE categoria SET nombre = ?, descripcion = ? WHERE id_categoria = ?'
        );
        return $stmt->execute([trim($data['nombre']), trim($data['descripcion'] ?? ''), $id]);
    }

    public function deactivate(int $id): bool
    {
        return $this->db->prepare(
            'UPDATE categoria SET activo = 0 WHERE id_categoria = ?'
        )->execute([$id]);
    }

    public function nombreExists(string $nombre, ?int $excludeId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM categoria WHERE nombre = ?';
        $params = [trim($nombre)];
        if ($excludeId !== null) {
            $sql    .= ' AND id_categoria != ?';
            $params[] = $excludeId;
        }
        return (int)$this->db->prepare($sql)->execute($params) && (int)$this->db->prepare($sql)->execute($params) > 0;
    }
}
