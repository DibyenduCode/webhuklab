<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class SavedRequest
{
    public static function listForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT * FROM `saved_requests` WHERE `user_id` = ? ORDER BY `updated_at` DESC"
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT * FROM `saved_requests` WHERE `id` = ? AND `user_id` = ? LIMIT 1"
        );
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function createForUser(int $userId, array $data): array
    {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            "INSERT INTO `saved_requests` (
                `user_id`, `name`, `method`, `url`, `query_params`, `headers`, `body_type`, `body`, `auth_type`, `created_at`, `updated_at`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            trim($data['name'] ?? 'Untitled Request'),
            strtoupper(trim($data['method'] ?? 'GET')),
            trim($data['url'] ?? ''),
            isset($data['query_params']) ? json_encode($data['query_params'], JSON_UNESCAPED_SLASHES) : null,
            isset($data['headers']) ? json_encode($data['headers'], JSON_UNESCAPED_SLASHES) : null,
            $data['body_type'] ?? 'none',
            $data['body'] ?? null,
            $data['auth_type'] ?? 'none',
            $now,
            $now,
        ]);

        $id = (int) $pdo->lastInsertId();
        return self::findForUser($id, $userId);
    }

    public static function updateForUser(int $id, int $userId, array $data): bool
    {
        $pdo = Database::getConnection();
        $fields = [];
        $params = [];

        $allowed = ['name', 'method', 'url', 'body_type', 'body', 'auth_type'];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $fields[] = "`{$col}` = ?";
                $params[] = $col === 'method' ? strtoupper(trim((string) $data[$col])) : $data[$col];
            }
        }

        if (array_key_exists('query_params', $data)) {
            $fields[] = "`query_params` = ?";
            $params[] = is_array($data['query_params']) ? json_encode($data['query_params'], JSON_UNESCAPED_SLASHES) : null;
        }

        if (array_key_exists('headers', $data)) {
            $fields[] = "`headers` = ?";
            $params[] = is_array($data['headers']) ? json_encode($data['headers'], JSON_UNESCAPED_SLASHES) : null;
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "`updated_at` = ?";
        $params[] = gmdate('Y-m-d H:i:s');

        $params[] = $id;
        $params[] = $userId;

        $sql = "UPDATE `saved_requests` SET " . implode(', ', $fields) . " WHERE `id` = ? AND `user_id` = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    public static function deleteForUser(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `saved_requests` WHERE `id` = ? AND `user_id` = ?");
        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() > 0;
    }
}
