<?php
/**
 * Modelo de Usuarios
 */
class Usuario
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Buscar usuario activo por correo (para login)
     *
     * @return array<string,mixed>|null
     */
    public function findByEmail(string $correo): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, s.nombre AS sucursal_nombre
             FROM usuario u
             LEFT JOIN sucursal s ON s.id_sucursal = u.id_sucursal
             WHERE u.correo = ? AND u.activo = 1'
        );
        $stmt->execute([strtolower(trim($correo))]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Buscar usuario por ID con roles y sucursal
     *
     * @return array<string,mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, s.nombre AS sucursal_nombre
             FROM usuario u
             LEFT JOIN sucursal s ON s.id_sucursal = u.id_sucursal
             WHERE u.id_usuario = ?'
        );
        $stmt->execute([$id]);
        $usuario = $stmt->fetch();
        if (!$usuario) {
            return null;
        }
        $usuario['roles'] = $this->getRoles($id);
        return $usuario;
    }

    /**
     * Obtener nombres de roles del usuario
     *
     * @return string[]
     */
    public function getRoles(int $idUsuario): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.nombre_rol
             FROM rol r
             JOIN usuario_rol ur ON ur.id_rol = r.id_rol
             WHERE ur.id_usuario = ?
             ORDER BY r.nombre_rol'
        );
        $stmt->execute([$idUsuario]);
        return array_column($stmt->fetchAll(), 'nombre_rol');
    }

    /**
     * Crear usuario con BCrypt (cost=12) y asignar rol + sucursal
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): int
    {
        $hash = password_hash(
            $data['password'],
            PASSWORD_BCRYPT,
            ['cost' => 12]
        );

        $stmt = $this->db->prepare(
            'INSERT INTO usuario (nombre, apellido, correo, password_hash, id_sucursal)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($data['nombre']),
            trim($data['apellido']),
            strtolower(trim($data['correo'])),
            $hash,
            !empty($data['id_sucursal']) ? (int)$data['id_sucursal'] : null,
        ]);
        $userId = (int)$this->db->lastInsertId();

        if (!empty($data['id_rol'])) {
            $this->db->prepare(
                'INSERT INTO usuario_rol (id_usuario, id_rol) VALUES (?, ?)'
            )->execute([$userId, (int)$data['id_rol']]);
        }

        return $userId;
    }

    /**
     * Actualizar datos del usuario (contraseña y sucursal opcionales)
     *
     * @param array<string,mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $fields = 'nombre = ?, apellido = ?, correo = ?, id_sucursal = ?';
        $params = [
            trim($data['nombre']),
            trim($data['apellido']),
            strtolower(trim($data['correo'])),
            !empty($data['id_sucursal']) ? (int)$data['id_sucursal'] : null,
        ];

        if (!empty($data['password'])) {
            $fields   .= ', password_hash = ?';
            $params[]  = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $params[] = $id;
        $stmt = $this->db->prepare("UPDATE usuario SET {$fields} WHERE id_usuario = ?");
        return $stmt->execute($params);
    }

    /**
     * Desactivar usuario (soft delete)
     */
    public function deactivate(int $id): bool
    {
        return $this->db->prepare(
            'UPDATE usuario SET activo = 0 WHERE id_usuario = ?'
        )->execute([$id]);
    }

    /**
     * Listar todos los usuarios con roles y sucursal
     *
     * @return array<int,array<string,mixed>>
     */
    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT u.*,
                    s.nombre AS sucursal_nombre,
                    s.ciudad AS sucursal_ciudad,
                    GROUP_CONCAT(r.nombre_rol ORDER BY r.nombre_rol SEPARATOR ", ") AS roles_texto
             FROM usuario u
             LEFT JOIN sucursal    s  ON s.id_sucursal = u.id_sucursal
             LEFT JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario
             LEFT JOIN rol         r  ON r.id_rol      = ur.id_rol
             GROUP BY u.id_usuario
             ORDER BY u.nombre, u.apellido'
        );
        return $stmt->fetchAll();
    }

    /**
     * Verificar si un correo ya está registrado
     */
    public function emailExists(string $correo, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM usuario WHERE correo = ? AND id_usuario != ?'
            );
            $stmt->execute([strtolower(trim($correo)), $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM usuario WHERE correo = ?');
            $stmt->execute([strtolower(trim($correo))]);
        }
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Reemplazar rol del usuario
     */
    public function updateRol(int $idUsuario, int $idRol): bool
    {
        $this->db->prepare(
            'DELETE FROM usuario_rol WHERE id_usuario = ?'
        )->execute([$idUsuario]);

        return $this->db->prepare(
            'INSERT INTO usuario_rol (id_usuario, id_rol) VALUES (?, ?)'
        )->execute([$idUsuario, $idRol]);
    }

    /**
     * Cambiar sucursal del usuario
     */
    public function updateSucursal(int $idUsuario, ?int $idSucursal): bool
    {
        return $this->db->prepare(
            'UPDATE usuario SET id_sucursal = ? WHERE id_usuario = ?'
        )->execute([$idSucursal, $idUsuario]);
    }
}
