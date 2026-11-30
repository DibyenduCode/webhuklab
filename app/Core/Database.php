<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $config = Config::get('database.connections.mysql');
        if (!$config) {
            throw new RuntimeException('Database configuration missing.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset'] ?? 'utf8mb4'
        );

        try {
            self::$pdo = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $config['options'] ?? [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            Logger::error('Database connection failed', ['code' => $e->getCode()]);
            // Safe message without exposing raw credentials or stack traces
            throw new RuntimeException('Could not connect to database server.');
        }

        return self::$pdo;
    }

    public static function createDatabaseIfNotExists(): void
    {
        $config = Config::get('database.connections.mysql');
        $dsnWithoutDb = sprintf('mysql:host=%s;port=%d;charset=%s', $config['host'], $config['port'], $config['charset'] ?? 'utf8mb4');
        
        $pdo = new PDO($dsnWithoutDb, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $config['database']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    public static function beginTransaction(): bool
    {
        return self::getConnection()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::getConnection()->commit();
    }

    public static function rollBack(): bool
    {
        return self::getConnection()->rollBack();
    }
}
