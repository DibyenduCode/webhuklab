<?php

declare(strict_types=1);

use Database\Migration;

final class m012_create_plans_table extends Migration
{
    public function up(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `plans` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `slug` VARCHAR(60) NOT NULL UNIQUE,
            `name` VARCHAR(100) NOT NULL,
            `description` VARCHAR(255) NULL,
            `price_monthly` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
            `currency` VARCHAR(10) NOT NULL DEFAULT 'USD',
            `monthly_outbound_limit` INT NOT NULL DEFAULT 100,
            `max_catchers` INT NOT NULL DEFAULT 2,
            `max_saved_requests` INT NOT NULL DEFAULT 10,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);

        // Seed starter tiers cleanly if empty
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `plans`")->fetchColumn();
        if ($count === 0) {
            $now = gmdate('Y-m-d H:i:s');
            $stmt = $pdo->prepare(
                "INSERT INTO `plans`
                 (`slug`, `name`, `description`, `price_monthly`, `currency`, `monthly_outbound_limit`, `max_catchers`, `max_saved_requests`, `is_default`, `is_active`, `sort_order`, `created_at`, `updated_at`)
                 VALUES (?, ?, ?, ?, 'USD', ?, ?, ?, ?, 1, ?, ?, ?)"
            );

            $stmt->execute(['free', 'Free Starter', 'Essential outbound webhook testing and inbound capture for solo developers.', 0.00, 100, 2, 10, 1, 1, $now, $now]);
            $stmt->execute(['pro', 'Pro Builder', 'Built for active n8n workflow builders and API teams requiring higher throughput.', 19.00, 5000, 20, 200, 0, 2, $now, $now]);
            $stmt->execute(['scale', 'Team Scale', 'Unlimited outbound testing, high-capacity catchers, and shared collection libraries.', 49.00, -1, -1, -1, 0, 3, $now, $now]);
        }
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS `plans`;");
    }
}
