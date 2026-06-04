<?php
/**
 * Modelo de Roles
 */
class Rol
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Obtener todos los roles del sistema
     *
     * @return array<int,array<string,mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM rol ORDER BY nombre_rol');
        return $stmt->fetchAll();
    }

    /**
     * Buscar rol por ID
     *
     * @return array<string,mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rol WHERE id_rol = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
