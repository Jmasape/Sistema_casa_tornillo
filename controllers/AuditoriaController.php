<?php
/**
 * Controlador de Auditoría (solo ADMIN)
 */
class AuditoriaController
{
    private AuditoriaLog $model;

    public function __construct()
    {
        requireRole('ADMIN');
        $this->model = new AuditoriaLog();
    }

    public function index(): void
    {
        $filtros = [
            'desde'      => trim($_GET['desde']      ?? ''),
            'hasta'      => trim($_GET['hasta']      ?? ''),
            'modulo'     => trim($_GET['modulo']     ?? ''),
            'id_usuario' => (int)($_GET['id_usuario'] ?? 0),
        ];
        $page    = max(1, (int)($_GET['p'] ?? 1));
        $perPage = 25;

        $logs       = $this->model->getAll($filtros, $page, $perPage);
        $total      = $this->model->countAll($filtros);
        $totalPages = (int)ceil($total / $perPage);
        $modulos    = $this->model->getModulos();

        // Lista de usuarios para filtro
        $db       = Database::getInstance()->getConnection();
        $usuarios = $db->query(
            'SELECT id_usuario, CONCAT(nombre," ",apellido) AS nombre_completo FROM usuario ORDER BY nombre'
        )->fetchAll();

        $flash = getFlash();
        require_once __DIR__ . '/../views/auditoria/index.php';
    }
}
