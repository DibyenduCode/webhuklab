<?php

declare(strict_types=1);

use Database\Migration;

final class m002_create_saved_requests_table extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `saved_requests` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `name` VARCHAR(160) NOT NULL,
            `method` VARCHAR(10) NOT NULL,
            `url` TEXT NOT NULL,
            `query_params` JSON NULL,
            `headers` JSON NULL,
            `body_type` VARCHAR(30) NOT NULL DEFAULT 'none',
            `body` LONGTEXT NULL,
            `auth_type` VARCHAR(30) NOT NULL DEFAULT 'none',
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            INDEX `idx_saved_requests_user_updated` (`user_id`, `updated_at`),
            CONSTRAINT `fk_saved_requests_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `saved_requests`;");
    }
}
