<?php

declare(strict_types=1);

use Database\Migration;

final class m005_create_captured_events_table extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `captured_events` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `catcher_endpoint_id` BIGINT UNSIGNED NOT NULL,
            `method` VARCHAR(10) NOT NULL,
            `path_info` VARCHAR(500) NULL,
            `query_params` JSON NULL,
            `headers_redacted` JSON NULL,
            `body` LONGTEXT NULL,
            `content_type` VARCHAR(255) NULL,
            `body_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `source_ip_hash` CHAR(64) NULL,
            `received_at` DATETIME NOT NULL,
            INDEX `idx_captured_events_catcher_received` (`catcher_endpoint_id`, `received_at`),
            CONSTRAINT `fk_captured_events_catcher` FOREIGN KEY (`catcher_endpoint_id`) REFERENCES `catcher_endpoints` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `captured_events`;");
    }
}
