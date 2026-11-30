<?php

declare(strict_types=1);

use Database\Migration;

final class m004_create_catcher_endpoints_table extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `catcher_endpoints` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `name` VARCHAR(160) NOT NULL,
            `token_hash` CHAR(64) NOT NULL UNIQUE,
            `allowed_methods` JSON NOT NULL,
            `response_status` SMALLINT NOT NULL DEFAULT 200,
            `response_content_type` VARCHAR(100) NOT NULL DEFAULT 'application/json',
            `response_body` TEXT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            `last_received_at` DATETIME NULL,
            INDEX `idx_catchers_user_created` (`user_id`, `created_at`),
            CONSTRAINT `fk_catchers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `catcher_endpoints`;");
    }
}
