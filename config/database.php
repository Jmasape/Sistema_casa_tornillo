<?php
/**
 * Conexión PDO con patrón Singleton
 * La Casa del Tornillo S.R.L.
 */
require_once __DIR__ . '/config.php';

class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;

    private function __construct() {}
    private function __clone() {}

    /** Obtener la instancia única (Singleton) */
    public static function getInstance(): static
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    /**
     * Obtener conexión PDO configurada
     *
     * @throws RuntimeException si no se puede conectar
     */
    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=utf8mb4',
                    DB_HOST,
                    DB_NAME
                );
                $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('[DB] ' . date('Y-m-d H:i:s') . ' - ' . $e->getMessage());
                throw new RuntimeException('No se pudo conectar a la base de datos. Contacte al administrador.');
            }
        }
        return $this->connection;
    }
}
