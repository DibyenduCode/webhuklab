<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class RequestHistory
{
    public static function listForUser(int $userId, array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::getConnection();
        $conditions = ['`user_id` = ?'];
        $params = [$userId];

        // Filter: method
        if (!empty($filters['method'])) {
            $conditions[] = '`method` = ?';
            $params[] = strtoupper(trim((string) $filters['method']));
        }

        // Filter: status (e.g. 2xx, 4xx, 5xx, or specific code)
        if (!empty($filters['status'])) {
            $status = trim((string) $filters['status']);
            if (str_ends_with($status, 'xx')) {
                $base = (int) $status[0];
                $conditions[] = '`response_status` >= ? AND `response_status` < ?';
                $params[] = $base * 100;
                $params[] = ($base + 1) * 100;
            } elseif ($status === 'err') {
                $conditions[] = '(`response_status` IS NULL OR `error_code` IS NOT NULL)';
            } else {
                $conditions[] = '`response_status` = ?';
                $params[] = (int) $status;
            }
        }

        // Filter: keyword (search target_host or url)
        if (!empty($filters['keyword'])) {
            $kw = '%' . trim((string) $filters['keyword']) . '%';
            $conditions[] = '(`target_host` LIKE ? OR `request_url_redacted` LIKE ?)';
            $params[] = $kw;
            $params[] = $kw;
        }

        // Filter: date range
        if (!empty($filters['date_from'])) {
            $conditions[] = '`created_at` >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = '`created_at` <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $whereClause = implode(' AND ', $conditions);

        // Count total matching records
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `request_history` WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Calculate pagination
        $perPage = max(1, min($perPage, 100)); // Hard max 100 per spec
        $totalPages = (int) ceil($total / $perPage);
        $page = max(1, min($page, max(1, $totalPages)));
        $offset = ($page - 1) * $perPage;

        // Fetch paginated records
        $sql = "SELECT `id`, `user_id`, `saved_request_id`, `method`, `target_host`,
                       `request_url_redacted`, `response_status`, `response_size_bytes`,
                       `response_time_ms`, `error_code`, `error_message_safe`, `created_at`
                FROM `request_history`
                WHERE {$whereClause}
                ORDER BY `created_at` DESC, `id` DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `request_history` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function deleteForUser(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `request_history` WHERE `id` = ? AND `user_id` = ?");
        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() > 0;
    }

    public static function clearForUser(int $userId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `request_history` WHERE `user_id` = ?");
        $stmt->execute([$userId]);

        return $stmt->rowCount();
    }
}
