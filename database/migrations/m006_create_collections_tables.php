<?php

declare(strict_types=1);

use Database\Migration;

final class m006_create_collections_tables extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql1 = "CREATE TABLE IF NOT EXISTS `collections` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `name` VARCHAR(160) NOT NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            INDEX `idx_collections_user_name` (`user_id`, `name`),
            CONSTRAINT `fk_collections_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $sql2 = "CREATE TABLE IF NOT EXISTS `collection_saved_requests` (
            `collection_id` BIGINT UNSIGNED NOT NULL,
            `saved_request_id` BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (`collection_id`, `saved_request_id`),
            CONSTRAINT `fk_csr_collection` FOREIGN KEY (`collection_id`) REFERENCES `collections` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_csr_saved_request` FOREIGN KEY (`saved_request_id`) REFERENCES `saved_requests` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql1);
        $pdo->exec($sql2);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `collection_saved_requests`;");
        $pdo->exec("DROP TABLE IF EXISTS `collections`;");
    }
}
