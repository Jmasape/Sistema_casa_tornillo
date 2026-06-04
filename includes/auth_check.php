<?php
/**
 * Middleware de autenticación y control de sesión
 * La Casa del Tornillo S.R.L.
 */

/**
 * Verificar que el usuario tenga sesión activa y no haya expirado.
 * Redirige a login si no está autenticado.
 */
function checkAuth(): void
{
    if (empty($_SESSION['usuario_id'])) {
        flash('error', 'Debe iniciar sesión para acceder al sistema.');
        header('Location: ' . BASE_URL . '/index.php?page=login');
        exit;
    }

    // Verificar timeout de sesión
    if (!empty($_SESSION['login_time'])) {
        $inactivo = time() - (int)$_SESSION['login_time'];
        if ($inactivo > SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            setcookie(session_name(), '', time() - 3600, '/');
            header('Location: ' . BASE_URL . '/index.php?page=login&timeout=1');
            exit;
        }
        // Renovar timestamp de actividad
        $_SESSION['login_time'] = time();
    }
}

/**
 * Exigir un rol específico para continuar.
 * Redirige al dashboard con mensaje de error si no tiene el rol.
 */
function requireRole(string $rol): void
{
    if (!hasRole($rol)) {
        flash('error', 'No tiene permisos para realizar esta acción.');
        header('Location: ' . BASE_URL . '/index.php?page=dashboard');
        exit;
    }
}
