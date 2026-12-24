<?php
/**
 * RP Beyond Limits — Database singleton (PDO + MySQL)
 *
 * Uses PDO prepared statements throughout (no string concatenation in SQL).
 */

namespace RPBL;

class DB {
    private static $pdo = null;

    public static function pdo(): \PDO {
        if (self::$pdo !== null) return self::$pdo;

        // Detect placeholder config — fail with a clear, helpful message
        if (strpos(Config::DB_PASS, 'CHANGE_ME') !== false
            || Config::DB_NAME === 'u123456789_rpbeyond'
            || Config::DB_USER === 'u123456789_rpbeyond') {
            throw new \RuntimeException(
                'DB_NOT_CONFIGURED: config/config.php still has placeholder credentials. '
                . 'Copy config/config.example.php to config/config.php and fill in real DB credentials. '
                . 'See /diagnostic.php for details.'
            );
        }

        $dsn = 'mysql:host=' . Config::DB_HOST . ';dbname=' . Config::DB_NAME
             . ';charset=' . Config::DB_CHARSET;

        $opts = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
            \PDO::ATTR_PERSISTENT => false,
        ];

        try {
            self::$pdo = new \PDO($dsn, Config::DB_USER, Config::DB_PASS, $opts);
        } catch (\PDOException $e) {
            // Never leak credentials. Log safe message only.
            self::$pdo = null;
            throw new \RuntimeException(
                'DB_CONNECTION_FAILED: Could not connect to MySQL. '
                . 'Check DB name/user/password in config.php and that the database exists in hPanel. '
                . 'See /diagnostic.php for details.'
            );
        }
        return self::$pdo;
    }

    /** True if config.php appears to have real (non-placeholder) DB credentials */
    public static function isConfigured(): bool {
        return strpos(Config::DB_PASS, 'CHANGE_ME') === false
            && Config::DB_NAME !== 'u123456789_rpbeyond'
            && Config::DB_USER !== 'u123456789_rpbeyond';
    }

    /** True if DB connection works AND key tables exist */
    public static function isReady(): bool {
        if (!self::isConfigured()) return false;
        try {
            $tables = self::pdo()->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);
            return in_array('directory_entries', $tables, true)
                && in_array('cms_users', $tables, true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Convenience: prepared query + fetch one row */
    public static function one(string $sql, array $params = []): ?array {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Convenience: prepared query + fetch all */
    public static function all(string $sql, array $params = []): array {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Convenience: prepared query + scalar */
    public static function scalar(string $sql, array $params = []) {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $v = $stmt->fetchColumn();
        return $v === false ? null : $v;
    }
}
