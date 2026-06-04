<?php
/**
 * Modelo de Auditoría / Log de Actividades
 */
class AuditoriaLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Registrar una acción en el log de auditoría.
     * Falla silenciosamente si la tabla no existe aún.
     */
    public function registrar(
        string $accion,
        string $modulo,
        string $descripcion = '',
        ?int $idUsuario = null,
        ?string $nombreUsuario = null
    ): void {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO log_actividad
                   (id_usuario, nombre_usuario, accion, modulo, descripcion, ip)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $idUsuario     ?? ($_SESSION['usuario_id'] ?? null),
                $nombreUsuario ?? (isset($_SESSION['nombre'])
                    ? $_SESSION['nombre'] . ' ' . ($_SESSION['apellido'] ?? '')
                    : null),
                $accion,
                $modulo,
                $descripcion,
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\PDOException) {
            // La tabla puede no existir antes de la migración
        }
    }

    /**
     * Listar entradas del log con filtros y paginación
     *
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function getAll(array $filtros = [], int $page = 1, int $perPage = 20): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filtros['desde'])) {
            $where[]  = 'fecha_hora >= ?';
            $params[] = $filtros['desde'] . ' 00:00:00';
        }
        if (!empty($filtros['hasta'])) {
            $where[]  = 'fecha_hora <= ?';
            $params[] = $filtros['hasta'] . ' 23:59:59';
        }
        if (!empty($filtros['modulo'])) {
            $where[]  = 'modulo = ?';
            $params[] = $filtros['modulo'];
        }
        if (!empty($filtros['id_usuario'])) {
            $where[]  = 'id_usuario = ?';
            $params[] = (int)$filtros['id_usuario'];
        }

        $whereSql = implode(' AND ', $where);
        $offset   = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            "SELECT * FROM log_actividad
             WHERE {$whereSql}
             ORDER BY fecha_hora DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->execute(array_merge($params, [$perPage, $offset]));
        return $stmt->fetchAll();
    }

    public function countAll(array $filtros = []): int
    {
        $where  = ['1=1'];
        $params = [];
        if (!empty($filtros['desde'])) { $where[] = 'fecha_hora >= ?'; $params[] = $filtros['desde'] . ' 00:00:00'; }
        if (!empty($filtros['hasta'])) { $where[] = 'fecha_hora <= ?'; $params[] = $filtros['hasta'] . ' 23:59:59'; }
        if (!empty($filtros['modulo'])) { $where[] = 'modulo = ?'; $params[] = $filtros['modulo']; }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM log_actividad WHERE ' . implode(' AND ', $where));
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /** Lista de módulos distintos en el log */
    public function getModulos(): array
    {
        try {
            $stmt = $this->db->query('SELECT DISTINCT modulo FROM log_actividad WHERE modulo IS NOT NULL ORDER BY modulo');
            return array_column($stmt->fetchAll(), 'modulo');
        } catch (\PDOException) {
            return [];
        }
    }
}
