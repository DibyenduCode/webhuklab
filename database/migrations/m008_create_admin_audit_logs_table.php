<?php

declare(strict_types=1);

use Database\Migration;

final class m008_create_admin_audit_logs_table extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `admin_user_id` BIGINT UNSIGNED NOT NULL,
            `action` VARCHAR(100) NOT NULL,
            `target_user_id` BIGINT UNSIGNED NULL,
            `metadata_safe` JSON NULL,
            `created_at` DATETIME NOT NULL,
            INDEX `idx_audit_admin_created` (`admin_user_id`, `created_at`),
            CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `admin_audit_logs`;");
    }
}
