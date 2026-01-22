<?php
/**
 * Database Connection Class
 * Singleton pattern untuk PDO connection
 */

declare(strict_types=1);

namespace Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    /**
     * Get database connection instance
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }

    /**
     * Check if running in production environment
     */
    private static function isProduction(): bool
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        return str_contains($host, 'pgb-berkarya.tsan.tech');
    }

    /**
     * Initialize database connection
     */
    private static function connect(): void
    {
        if (empty(self::$config)) {
            $configFile = self::isProduction()
                ? __DIR__ . '/../config/database.production.php'
                : __DIR__ . '/../config/database.php';
            self::$config = require $configFile;
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            self::$config['host'],
            self::$config['dbname'],
            self::$config['charset']
        );

        try {
            self::$instance = new PDO(
                $dsn,
                self::$config['username'],
                self::$config['password'],
                self::$config['options']
            );
        } catch (PDOException $e) {
            // Log error but don't expose details
            error_log('Database connection failed: ' . $e->getMessage());
            throw new PDOException('Sambungan database gagal. Sila hubungi pentadbir sistem.');
        }
    }

    /**
     * Close database connection
     */
    public static function close(): void
    {
        self::$instance = null;
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Prevent unserialization
     */
    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
