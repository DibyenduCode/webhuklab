<?php

declare(strict_types=1);

use Database\Migration;

final class m007_create_usage_events_table extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `usage_events` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` BIGINT UNSIGNED NULL,
            `event_type` VARCHAR(60) NOT NULL,
            `direction` ENUM('outbound', 'inbound', 'system') NULL,
            `http_status` SMALLINT NULL,
            `duration_ms` INT UNSIGNED NULL,
            `payload_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL,
            INDEX `idx_usage_created` (`created_at`),
            INDEX `idx_usage_user_created` (`user_id`, `created_at`),
            INDEX `idx_usage_type_created` (`event_type`, `created_at`),
            CONSTRAINT `fk_usage_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `usage_events`;");
    }
}
