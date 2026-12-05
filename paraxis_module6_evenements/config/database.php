<?php

require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../services/SchemaUpgrade.php';

/**
 * Database connection (Singleton PDO with prepared statements).
 * Uses PDO::ATTR_EMULATE_PREPARES => false and PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION.
 */
class Database
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            $c   = config('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $c['host'],
                $c['port'],
                $c['name']
            );
            try {
                self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                SchemaUpgrade::ensure(self::$pdo);
            } catch (PDOException $e) {
                http_response_code(500);
                exit("Database connection failed. Is MySQL started in XAMPP, and did you import 'database/paraxis.sql'? (check config/config.php)");
            }
        }
        return self::$pdo;
    }

    public static function pdo()
    {
        return self::getConnexion();
    }

    /** Runs a prepared statement and returns it (use ->fetch(), ->fetchAll(), ->fetchColumn(), ->rowCount()) */
    public static function query($sql, $params = [])
    {
        $stmt = self::getConnexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
