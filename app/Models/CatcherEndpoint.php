<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class CatcherEndpoint
{
    public static function listForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT ep.*, COUNT(ce.id) AS event_count
                FROM `catcher_endpoints` ep
                LEFT JOIN `captured_events` ce ON ep.id = ce.catcher_endpoint_id
                WHERE ep.user_id = ?
                GROUP BY ep.id
                ORDER BY ep.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `catcher_endpoints` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function findByTokenHash(string $tokenHash): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `catcher_endpoints` WHERE `token_hash` = ? LIMIT 1");
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function create(int $userId, string $name, string $tokenHash, array $allowedMethods, int $responseStatus = 200, string $contentType = 'application/json', ?string $responseBody = null): array
    {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            "INSERT INTO `catcher_endpoints` (
                `user_id`, `name`, `token_hash`, `allowed_methods`, `response_status`, `response_content_type`, `response_body`, `is_active`, `created_at`, `updated_at`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)"
        );

        $stmt->execute([
            $userId,
            trim($name),
            $tokenHash,
            json_encode($allowedMethods, JSON_UNESCAPED_SLASHES),
            $responseStatus,
            $contentType,
            $responseBody ?? '{"success":true,"message":"Webhook received"}',
            $now,
            $now,
        ]);

        $id = (int) $pdo->lastInsertId();
        return self::findForUser($id, $userId);
    }

    public static function updateTokenHash(int $id, int $userId, string $newTokenHash): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE `catcher_endpoints` SET `token_hash` = ?, `updated_at` = UTC_TIMESTAMP() WHERE `id` = ? AND `user_id` = ?"
        );
        $stmt->execute([$newTokenHash, $id, $userId]);

        return $stmt->rowCount() > 0;
    }

    public static function toggleActive(int $id, int $userId, bool $isActive): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE `catcher_endpoints` SET `is_active` = ?, `updated_at` = UTC_TIMESTAMP() WHERE `id` = ? AND `user_id` = ?"
        );
        $stmt->execute([(int) $isActive, $id, $userId]);

        return $stmt->rowCount() > 0;
    }

    public static function updateLastReceived(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE `catcher_endpoints` SET `last_received_at` = UTC_TIMESTAMP() WHERE `id` = ?");
        $stmt->execute([$id]);
    }

    public static function deleteForUser(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `catcher_endpoints` WHERE `id` = ? AND `user_id` = ?");
        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() > 0;
    }
}
