<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

final class MigrationRunner
{
    private PDO $pdo;
    private string $migrationsPath;

    public function __construct(string $migrationsPath)
    {
        $this->migrationsPath = rtrim($migrationsPath, '/\\') . DIRECTORY_SEPARATOR;
        try {
            Database::createDatabaseIfNotExists();
        } catch (Throwable $e) {
            // Shared hosts like cPanel often pre-create the database without GRANT CREATE privilege.
            // Proceed to direct database connection.
        }
        $this->pdo = Database::getConnection();
        $this->ensureMigrationsTable();
    }

    private function ensureMigrationsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `migrations` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `migration` VARCHAR(255) NOT NULL UNIQUE,
            `batch` INT UNSIGNED NOT NULL,
            `applied_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $this->pdo->exec($sql);
    }

    public function run(): array
    {
        $applied = $this->getAppliedMigrations();
        $files = glob($this->migrationsPath . '*.php');
        sort($files);

        $nextBatch = $this->getNextBatchNumber();
        $executed = [];

        foreach ($files as $file) {
            $migrationName = basename($file, '.php');
            if (in_array($migrationName, $applied, true)) {
                continue;
            }

            require_once $file;
            $className = $this->extractClassName($file);

            if (!class_exists($className)) {
                throw new RuntimeException("Migration class '{$className}' not found in {$file}");
            }

            $migration = new $className();

            try {
                $hasTransaction = false;
                // Note: MySQL DDL statements cause implicit commits
                $migration->up($this->pdo);

                $stmt = $this->pdo->prepare(
                    "INSERT INTO `migrations` (`migration`, `batch`, `applied_at`) VALUES (?, ?, UTC_TIMESTAMP())"
                );
                $stmt->execute([$migrationName, $nextBatch]);

                if ($this->pdo->inTransaction()) {
                    $this->pdo->commit();
                }
                $executed[] = $migrationName;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                Logger::error("Migration failed: {$migrationName}", ['error' => $e->getMessage()]);
                throw new RuntimeException("Failed to run migration {$migrationName}: " . $e->getMessage(), 0, $e);
            }
        }

        return $executed;
    }

    private function getAppliedMigrations(): array
    {
        $stmt = $this->pdo->query("SELECT `migration` FROM `migrations` ORDER BY `id` ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    private function getNextBatchNumber(): int
    {
        $stmt = $this->pdo->query("SELECT MAX(`batch`) FROM `migrations`");
        $max = $stmt->fetchColumn();
        return ($max !== false && $max !== null) ? ((int) $max + 1) : 1;
    }

    private function extractClassName(string $file): string
    {
        $content = file_get_contents($file);
        if ($content === false) {
            throw new RuntimeException("Could not read migration file {$file}");
        }

        if (preg_match('/class\s+([a-zA-Z0-9_]+)/', $content, $matches)) {
            return $matches[1];
        }

        throw new RuntimeException("Could not determine migration class name in {$file}");
    }
}
