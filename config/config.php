<?php
/**
 * Configuración global del sistema
 * La Casa del Tornillo S.R.L.
 */

// Credenciales de base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'bd_casa_tornillo');
define('DB_USER', 'root');
define('DB_PASS', '');

// URL base del proyecto (ajustar si cambia el entorno)
define('BASE_URL', 'http://localhost/casa_tornillo');

// Timeout de sesión en segundos (1 hora)
define('SESSION_TIMEOUT', 3600);

// Nombre de la aplicación
define('APP_NAME', 'La Casa del Tornillo S.R.L.');

// Ruta del archivo de logs
define('LOG_FILE', __DIR__ . '/../logs/app.log');

// Máximo de intentos de login fallidos
define('MAX_LOGIN_ATTEMPTS', 5);

// Items por página en listados
define('ITEMS_PER_PAGE', 10);

// Autoload de clases (models y controllers)
spl_autoload_register(function (string $className): void {
    $candidates = [
        __DIR__ . '/../models/'      . $className . '.php',
        __DIR__ . '/../controllers/' . $className . '.php',
    ];
    foreach ($candidates as $file) {
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
