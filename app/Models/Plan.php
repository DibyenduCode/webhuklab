<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;

final class Plan
{
    public static function all(bool $onlyActive = false): array
    {
        $pdo = Database::getConnection();
        $where = $onlyActive ? "WHERE p.is_active = 1" : "";

        $sql = "SELECT p.*,
                       (SELECT COUNT(*) FROM `users` u WHERE u.plan_id = p.id) AS subscriber_count
                FROM `plans` p
                {$where}
                ORDER BY p.sort_order ASC, p.price_monthly ASC, p.id ASC";

        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return array_map([self::class, 'normalize'], $rows);
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `plans` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? self::normalize($row) : null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `plans` WHERE `slug` = ? LIMIT 1");
        $stmt->execute([strtolower(trim($slug))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? self::normalize($row) : null;
    }

    public static function getDefaultPlan(): ?array
    {
        $pdo = Database::getConnection();
        $row = $pdo->query("SELECT * FROM `plans` WHERE `is_default` = 1 AND `is_active` = 1 ORDER BY `id` ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $row = $pdo->query("SELECT * FROM `plans` WHERE `is_active` = 1 ORDER BY `price_monthly` ASC, `id` ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }
        return $row ? self::normalize($row) : null;
    }

    public static function create(array $data): array
    {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $slug = self::sanitizeSlug((string) ($data['slug'] ?? $data['name'] ?? ''));
        if ($slug === '') {
            throw new RuntimeException('Plan slug or name is required.');
        }

        if (self::findBySlug($slug) !== null) {
            throw new RuntimeException("A plan with slug '{$slug}' already exists.");
        }

        $isDefault = !empty($data['is_default']) ? 1 : 0;
        if ($isDefault === 1) {
            $pdo->exec("UPDATE `plans` SET `is_default` = 0");
        }

        $stmt = $pdo->prepare(
            "INSERT INTO `plans`
             (`slug`, `name`, `description`, `price_monthly`, `currency`, `monthly_outbound_limit`, `max_catchers`, `max_saved_requests`, `is_default`, `is_active`, `sort_order`, `created_at`, `updated_at`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $slug,
            trim((string) ($data['name'] ?? 'Custom Plan')),
            trim((string) ($data['description'] ?? '')) ?: null,
            round(max(0, (float) ($data['price_monthly'] ?? 0)), 2),
            strtoupper(trim((string) ($data['currency'] ?? 'USD'))) ?: 'USD',
            (int) ($data['monthly_outbound_limit'] ?? 100),
            (int) ($data['max_catchers'] ?? 2),
            (int) ($data['max_saved_requests'] ?? 10),
            $isDefault,
            array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : 1,
            (int) ($data['sort_order'] ?? 10),
            $now,
            $now,
        ]);

        $id = (int) $pdo->lastInsertId();
        return self::findById($id) ?? [];
    }

    public static function update(int $id, array $data): bool
    {
        $existing = self::findById($id);
        if (!$existing) {
            throw new RuntimeException('Plan not found.');
        }

        $pdo = Database::getConnection();
        $isDefault = !empty($data['is_default']) ? 1 : 0;
        if ($isDefault === 1) {
            $pdo->exec("UPDATE `plans` SET `is_default` = 0");
        }

        $stmt = $pdo->prepare(
            "UPDATE `plans` SET
                `name` = ?,
                `description` = ?,
                `price_monthly` = ?,
                `monthly_outbound_limit` = ?,
                `max_catchers` = ?,
                `max_saved_requests` = ?,
                `is_default` = ?,
                `is_active` = ?,
                `updated_at` = ?
             WHERE `id` = ?"
        );

        return $stmt->execute([
            trim((string) ($data['name'] ?? $existing['name'])),
            trim((string) ($data['description'] ?? ($existing['description'] ?? ''))) ?: null,
            round(max(0, (float) ($data['price_monthly'] ?? $existing['price_monthly'])), 2),
            (int) ($data['monthly_outbound_limit'] ?? $existing['monthly_outbound_limit']),
            (int) ($data['max_catchers'] ?? $existing['max_catchers']),
            (int) ($data['max_saved_requests'] ?? $existing['max_saved_requests']),
            $isDefault,
            !empty($data['is_active']) ? 1 : 0,
            gmdate('Y-m-d H:i:s'),
            $id,
        ]);
    }

    public static function delete(int $id): bool
    {
        $plan = self::findById($id);
        if (!$plan) {
            throw new RuntimeException('Plan not found.');
        }

        if (!empty($plan['is_default'])) {
            throw new RuntimeException('Cannot delete the default starter plan. Set another plan as default first.');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `plans` WHERE `id` = ?");
        return $stmt->execute([$id]);
    }

    private static function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['price_monthly'] = (float) $row['price_monthly'];
        $row['monthly_outbound_limit'] = (int) $row['monthly_outbound_limit'];
        $row['max_catchers'] = (int) $row['max_catchers'];
        $row['max_saved_requests'] = (int) $row['max_saved_requests'];
        $row['is_default'] = (bool) $row['is_default'];
        $row['is_active'] = (bool) $row['is_active'];
        $row['sort_order'] = (int) ($row['sort_order'] ?? 0);
        $row['subscriber_count'] = (int) ($row['subscriber_count'] ?? 0);
        return $row;
    }

    private static function sanitizeSlug(string $raw): string
    {
        $slug = strtolower(trim($raw));
        $slug = preg_replace('/[^a-z0-9\-_]+/', '-', $slug) ?? '';
        return trim($slug, '-');
    }
}
