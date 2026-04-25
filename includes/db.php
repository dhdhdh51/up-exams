<?php
/**
 * Database Connection - PDO Singleton
 */

class DB {
    private static ?PDO $instance = null;

    public static function conn(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (DEBUG_MODE) {
                    die('Database connection failed: ' . $e->getMessage());
                }
                die('Service temporarily unavailable. Please try again later.');
            }
        }
        return self::$instance;
    }

    /** Run a SELECT and return all rows */
    public static function query(string $sql, array $params = []): array {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Run a SELECT and return a single row */
    public static function queryOne(string $sql, array $params = []): ?array {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Run an INSERT/UPDATE/DELETE and return affected rows */
    public static function execute(string $sql, array $params = []): int {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /** Run an INSERT and return last insert ID */
    public static function insert(string $sql, array $params = []): int {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        return (int) self::conn()->lastInsertId();
    }

    /** Fetch single scalar value */
    public static function scalar(string $sql, array $params = []): mixed {
        $stmt = self::conn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /** Begin transaction */
    public static function beginTransaction(): void {
        self::conn()->beginTransaction();
    }

    /** Commit transaction */
    public static function commit(): void {
        self::conn()->commit();
    }

    /** Rollback transaction */
    public static function rollback(): void {
        self::conn()->rollBack();
    }

    /** Get settings value */
    public static function setting(string $key, mixed $default = null): mixed {
        static $cache = [];
        if (!isset($cache[$key])) {
            $val = self::scalar("SELECT `value` FROM `settings` WHERE `key` = ?", [$key]);
            $cache[$key] = $val !== false ? $val : null;
        }
        return $cache[$key] ?? $default;
    }
}
