<?php

declare(strict_types=1);

use Database\Migration;

final class m013_add_plan_id_to_users_table extends Migration
{
    public function up(PDO $pdo): void
    {
        // Add plan_id and plan_assigned_at if missing
        $cols = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'plan_id'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec(
                "ALTER TABLE `users`
                 ADD COLUMN `plan_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `status`,
                 ADD COLUMN `plan_assigned_at` DATETIME NULL DEFAULT NULL AFTER `plan_id`,
                 ADD INDEX `idx_users_plan_id` (`plan_id`),
                 ADD CONSTRAINT `fk_users_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE SET NULL"
            );
        }
    }

    public function down(PDO $pdo): void
    {
        try {
            $pdo->exec("ALTER TABLE `users` DROP FOREIGN KEY `fk_users_plan`");
        } catch (Throwable $e) {
        }
        try {
            $pdo->exec("ALTER TABLE `users` DROP COLUMN `plan_assigned_at`, DROP COLUMN `plan_id`");
        } catch (Throwable $e) {
        }
    }
}
