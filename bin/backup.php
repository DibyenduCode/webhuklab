<?php

declare(strict_types=1);

/**
 * WebhookLab CLI Database Backup Tool
 * Exports full database schema and records to storage/backups/
 */

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');

use App\Core\Config;
use App\Core\Database;

echo "=== WebhookLab Database Backup Utility ===\n";

try {
    $pdo = Database::getConnection();
    $dbName = Config::get('database.connections.mysql.database', 'webhooklab');

    $backupDir = $baseDir . 'storage' . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }

    $timestamp = gmdate('Ymd_His');
    $filename = "webhooklab_backup_{$timestamp}.sql";
    $filepath = $backupDir . DIRECTORY_SEPARATOR . $filename;

    $handle = fopen($filepath, 'w');
    if (!$handle) {
        throw new RuntimeException("Unable to open backup file for writing: {$filepath}");
    }

    fwrite($handle, "-- WebhookLab Database Dump\n");
    fwrite($handle, "-- Generated: " . gmdate('Y-m-d H:i:s') . " UTC\n");
    fwrite($handle, "-- Database: {$dbName}\n\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\nSET NAMES utf8mb4;\n\n");

    // Fetch tables
    $tablesStmt = $pdo->query("SHOW TABLES");
    $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        fwrite($handle, "\n-- Table structure for table `{$table}`\n");
        fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

        $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
        $createRow = $createStmt->fetch(PDO::FETCH_ASSOC);
        $createSql = $createRow['Create Table'] ?? '';
        fwrite($handle, $createSql . ";\n\n");

        // Dump data
        $rowsStmt = $pdo->query("SELECT * FROM `{$table}`");
        $rowCount = 0;

        while ($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) {
            $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
            $vals = array_map(function ($val) use ($pdo) {
                if ($val === null) {
                    return 'NULL';
                }
                return $pdo->quote((string) $val);
            }, array_values($row));

            $insertSql = "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            fwrite($handle, $insertSql);
            $rowCount++;
        }

        echo "  - Backed up table `{$table}` ({$rowCount} rows)\n";
    }

    fwrite($handle, "\nSET FOREIGN_KEY_CHECKS = 1;\n");
    fclose($handle);

    $size = filesize($filepath);
    $sizeFormatted = round($size / 1024, 2) . ' KB';

    echo "\nBackup completed successfully!\n";
    echo "  File: {$filepath}\n";
    echo "  Size: {$sizeFormatted}\n";
    exit(0);

} catch (Throwable $e) {
    echo "\n[ERROR] Backup failed: " . $e->getMessage() . "\n";
    exit(1);
}
