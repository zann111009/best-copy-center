<?php
/**
 * Singleton koneksi PDO + prepared statements.
 */
class Database
{
    /** @var PDO|null */
    private static $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = require BASE_PATH . '/config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ];
            $initCommand = "SET NAMES {$config['charset']}, sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'";
            if (defined('Pdo\\Mysql::ATTR_INIT_COMMAND')) {
                $options[\Pdo\Mysql::ATTR_INIT_COMMAND] = $initCommand;
            } else {
                $options[PDO::MYSQL_ATTR_INIT_COMMAND] = $initCommand;
            }
            self::$pdo = new PDO($dsn, $config['username'], $config['password'], $options);
        } catch (PDOException $e) {
            error_log('[BCC DB] ' . $e->getMessage());
            throw new RuntimeException(
                'Koneksi database gagal. Pastikan MySQL XAMPP aktif dan database "best_copy_center" sudah diimpor. '
                . 'Detail: ' . $e->getMessage()
            );
        }

        return self::$pdo;
    }

    public static function begin(): void
    {
        self::pdo()->beginTransaction();
    }

    public static function commit(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->commit();
        }
    }

    public static function rollback(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->rollBack();
        }
    }
}
