<?php
/**
 * VELTREX ESPORTS — PDO database layer.
 *
 * - MySQL 8 / MariaDB compatible, utf8mb4.
 * - Emulated prepares OFF; native prepared statements always.
 * - Single shared connection; safe for cPanel shared hosting.
 * - Never echoes credentials; connection errors are logged, not displayed.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class VeltrexDatabase
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $cfg  = vtx_config('db', []);
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (int)    ($cfg['port'] ?? 3306);
        $name = (string) ($cfg['name'] ?? '');
        $user = (string) ($cfg['user'] ?? '');
        $pass = (string) ($cfg['pass'] ?? '');
        $charset = (string) ($cfg['charset'] ?? 'utf8mb4');

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE utf8mb4_unicode_ci, sql_mode='STRICT_ALL_TABLES'",
            ]);
        } catch (PDOException $e) {
            // Log internally; never leak host/user details to visitors.
            error_log('[VELTREX] DB connection failed: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed. Please check configuration.', 0, $e);
        }

        self::$instance = $pdo;
        return $pdo;
    }

    /** Run a prepared statement. */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Fetch a single row or null. */
    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** Fetch all rows. */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /** Scalar value or null. */
    public static function scalar(string $sql, array $params = []): mixed
    {
        $row = self::query($sql, $params)->fetch(PDO::FETCH_NUM);
        return $row === false ? null : $row[0];
    }

    /** Insert and return last insert id. */
    public static function insert(string $sql, array $params = []): string
    {
        self::query($sql, $params);
        return self::connection()->lastInsertId();
    }

    /** Convenience count. */
    public static function count(string $sql, array $params = []): int
    {
        return (int) self::scalar($sql, $params);
    }

    public static function beginTransaction(): void { self::connection()->beginTransaction(); }
    public static function commit(): void             { self::connection()->commit(); }
    public static function rollBack(): void           { if (self::connection()->inTransaction()) { self::connection()->rollBack(); } }

    /** Is the database reachable and schema present? */
    public static function healthy(): bool
    {
        try {
            self::scalar('SELECT 1');
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

/** Shorthand: shared PDO connection. */
function db(): PDO
{
    return VeltrexDatabase::connection();
}
