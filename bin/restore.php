<?php

declare(strict_types=1);

/**
 * WebhookLab CLI Database Restore Tool
 * Restores database from a SQL dump file.
 * Usage: php bin/restore.php [path_to_backup.sql] [--force]
 */

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');

use App\Core\Config;
use App\Core\Database;

echo "=== WebhookLab Database Restore Utility ===\n";

$backupFile = $argv[1] ?? null;
$force = in_array('--force', $argv, true);

if ($backupFile === '--force') {
    $backupFile = null;
}

if (!$backupFile) {
    // Look in storage/backups/
    $backupDir = $baseDir . 'storage' . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($backupDir)) {
        echo "[ERROR] No backups directory found at {$backupDir}\n";
        exit(1);
    }

    $files = glob($backupDir . DIRECTORY_SEPARATOR . 'webhooklab_backup_*.sql');
    if (empty($files)) {
        echo "[ERROR] No backup files found in {$backupDir}\n";
        exit(1);
    }

    // Sort newest first
    rsort($files);
    $backupFile = $files[0];
    echo "No file specified. Using most recent backup:\n  -> {$backupFile}\n";
}

if (!file_exists($backupFile)) {
    echo "[ERROR] Backup file not found: {$backupFile}\n";
    exit(1);
}

try {
    $pdo = Database::getConnection();
    $dbName = Config::get('database.connections.mysql.database', 'webhooklab');

    echo "Target Database: {$dbName}\n";
    echo "Restoring from: {$backupFile}\n";

    $sqlContent = file_get_contents($backupFile);
    if ($sqlContent === false) {
        throw new RuntimeException("Could not read backup file.");
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec($sqlContent);
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    $tablesStmt = $pdo->query("SHOW TABLES");
    $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);

    echo "\nDatabase restored successfully! Verified " . count($tables) . " tables.\n";
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        echo "  - Table `{$table}`: {$count} rows\n";
    }

    exit(0);
} catch (Throwable $e) {
    echo "\n[ERROR] Restore failed: " . $e->getMessage() . "\n";
    exit(1);
}
