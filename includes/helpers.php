<?php
/**
 * Funciones auxiliares globales
 * La Casa del Tornillo S.R.L.
 */

/**
 * Generar una URL limpia del sistema.
 *
 * Ejemplos:
 *   url('dashboard')                    → /casa_tornillo/dashboard
 *   url('productos')                    → /casa_tornillo/productos
 *   url('productos', 'create')          → /casa_tornillo/productos/create
 *   url('productos', 'edit', 5)         → /casa_tornillo/productos/edit/5
 *   url('reportes', 'stock', 0, ['p']) → /casa_tornillo/reportes/stock?p=2
 */
function url(string $page = 'dashboard', string $action = '', int $id = 0, array $params = []): string
{
    $base = rtrim(BASE_URL, '/');
    $path = '/' . ltrim($page, '/');

    if ($action !== '' && $action !== 'index') {
        $path .= '/' . $action;
    }
    if ($id > 0) {
        $path .= '/' . $id;
    }
    if (!empty($params)) {
        $path .= '?' . http_build_query($params);
    }

    return $base . $path;
}

/**
 * Redirigir a una página del sistema con URL limpia.
 *
 * Nuevos parámetros: redirect('productos', 'create')
 * Compatibilidad:   redirect('index.php?page=X')  ← sigue funcionando
 */
function redirect(string $page = 'dashboard', string $action = '', int $id = 0, array $params = []): never
{
    // Compatibilidad con el formato antiguo: redirect('index.php?page=X')
    if (str_contains($page, 'index.php') || str_contains($page, '?page=')) {
        header('Location: ' . BASE_URL . '/' . ltrim($page, '/'));
        exit;
    }

    header('Location: ' . url($page, $action, $id, $params));
    exit;
}

/**
 * Guardar un mensaje flash en sesión.
 * @param string $tipo  'success' | 'error' | 'warning' | 'info'
 */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/**
 * Obtener y limpiar el mensaje flash.
 * @return array{tipo:string,mensaje:string}|null
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/** Verificar si el usuario en sesión tiene un rol específico */
function hasRole(string $rol): bool
{
    return !empty($_SESSION['roles'])
        && in_array(strtoupper($rol), array_map('strtoupper', $_SESSION['roles']), true);
}

/** Generar (o reutilizar) el token CSRF de la sesión */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Verificar token CSRF */
function verifyCsrfToken(string $token): bool
{
    return !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Sanitizar valor para output HTML */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Formatear fecha de Y-m-d a d/m/Y */
function formatFecha(?string $fecha): string
{
    if (empty($fecha)) return '—';
    $dt = DateTime::createFromFormat('Y-m-d', substr($fecha, 0, 10));
    return $dt ? $dt->format('d/m/Y') : $fecha;
}

/** Formatear monto en soles peruanos */
function formatMonto(?float $monto): string
{
    return 'S/. ' . number_format((float)($monto ?? 0), 2, '.', ',');
}

/** Escribir en el log de la aplicación */
function appLog(string $nivel, string $mensaje): void
{
    $usuario = $_SESSION['correo'] ?? 'anónimo';
    $ip      = $_SERVER['REMOTE_ADDR'] ?? '?';
    $linea   = sprintf("[%s] [%s] [%s] [%s] %s\n",
        date('Y-m-d H:i:s'), strtoupper($nivel), $ip, $usuario, $mensaje);
    @error_log($linea, 3, LOG_FILE);
}

/** Registrar acción en auditoría (BD + log) */
function auditar(string $accion, string $modulo, string $descripcion = ''): void
{
    appLog('info', "[{$modulo}] {$accion}: {$descripcion}");
    try {
        if (class_exists('AuditoriaLog')) {
            (new AuditoriaLog())->registrar($accion, $modulo, $descripcion);
        }
    } catch (\Throwable) {}
}

/**
 * Contar productos bajo stock mínimo (caché 90 s en sesión)
 */
function getBajoStockCount(): int
{
    $now = time();
    if (isset($_SESSION['_bsc_ts'], $_SESSION['_bsc_val'])
        && ($now - $_SESSION['_bsc_ts']) < 90) {
        return (int)$_SESSION['_bsc_val'];
    }
    try {
        $cnt = (int)Database::getInstance()->getConnection()
            ->query('SELECT COUNT(*) FROM producto WHERE activo=1 AND stock_actual<stock_minimo')
            ->fetchColumn();
        $_SESSION['_bsc_val'] = $cnt;
        $_SESSION['_bsc_ts']  = $now;
        return $cnt;
    } catch (\Throwable) {
        return 0;
    }
}

/**
 * Contar productos cuyo saldo llegó (o bajó) al nivel del stock inicial registrado (caché 90 s en sesión)
 */
function getNivelInicialCount(): int
{
    $now = time();
    if (isset($_SESSION['_nic_ts'], $_SESSION['_nic_val'])
        && ($now - $_SESSION['_nic_ts']) < 90) {
        return (int)$_SESSION['_nic_val'];
    }
    try {
        $cnt = (int)Database::getInstance()->getConnection()
            ->query('SELECT COUNT(*) FROM producto WHERE activo=1 AND stock_inicial>0 AND stock_actual<=stock_inicial')
            ->fetchColumn();
        $_SESSION['_nic_val'] = $cnt;
        $_SESSION['_nic_ts']  = $now;
        return $cnt;
    } catch (\Throwable) {
        return 0;
    }
}

/**
 * Renderizar paginación Bootstrap con URLs limpias.
 *
 * @param int   $totalPages   Número total de páginas
 * @param int   $currentPage  Página actual
 * @param array $extraParams  Parámetros extra (incluir 'page' y 'action')
 */
function paginacion(int $totalPages, int $currentPage, array $extraParams = []): string
{
    if ($totalPages <= 1) return '';

    // Determinar la base de la URL: si tiene page/action limpios, usarlos
    $pageName   = $extraParams['page']   ?? '';
    $actionName = $extraParams['action'] ?? '';
    unset($extraParams['page'], $extraParams['action']);

    $html = '<nav aria-label="Paginación"><ul class="pagination justify-content-center flex-wrap mb-0">';

    $range = 2;
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($i !== 1 && $i !== $totalPages && abs($i - $currentPage) > $range) {
            if (abs($i - $currentPage) === $range + 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            continue;
        }
        $params = array_merge($extraParams, ['p' => $i]);
        $urlStr = $pageName
            ? url($pageName, $actionName, 0, $params)
            : (BASE_URL . '/?' . http_build_query(array_merge(['page' => $pageName, 'action' => $actionName], $params)));
        $active = ($i === $currentPage) ? 'active' : '';
        $html  .= "<li class=\"page-item {$active}\"><a class=\"page-link\" href=\"{$urlStr}\">{$i}</a></li>";
    }

    $html .= '</ul></nav>';
    return $html;
}
