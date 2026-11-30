<?php

declare(strict_types=1);

use Database\Migration;

final class m003_create_request_history_table extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `request_history` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `saved_request_id` BIGINT UNSIGNED NULL,
            `method` VARCHAR(10) NOT NULL,
            `target_host` VARCHAR(255) NOT NULL,
            `request_url_redacted` TEXT NOT NULL,
            `request_headers_redacted` JSON NULL,
            `request_body_redacted` LONGTEXT NULL,
            `response_status` SMALLINT NULL,
            `response_headers` JSON NULL,
            `response_body` LONGTEXT NULL,
            `response_content_type` VARCHAR(255) NULL,
            `response_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `response_time_ms` INT UNSIGNED NULL,
            `error_code` VARCHAR(60) NULL,
            `error_message_safe` VARCHAR(500) NULL,
            `created_at` DATETIME NOT NULL,
            INDEX `idx_history_user_created` (`user_id`, `created_at`),
            INDEX `idx_history_user_status_created` (`user_id`, `response_status`, `created_at`),
            INDEX `idx_history_user_method_created` (`user_id`, `method`, `created_at`),
            CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_history_saved_request` FOREIGN KEY (`saved_request_id`) REFERENCES `saved_requests` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `request_history`;");
    }
}
