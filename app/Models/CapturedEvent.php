<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class CapturedEvent
{
    public static function listForCatcher(int $catcherId, int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::getConnection();

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `captured_events` WHERE `catcher_endpoint_id` = ?");
        $countStmt->execute([$catcherId]);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min($perPage, 100));
        $totalPages = (int) ceil($total / $perPage);
        $page = max(1, min($page, max(1, $totalPages)));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT `id`, `catcher_endpoint_id`, `method`, `path_info`, `content_type`, `body_size_bytes`, `source_ip_hash`, `received_at`
                FROM `captured_events`
                WHERE `catcher_endpoint_id` = ?
                ORDER BY `received_at` DESC, `id` DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$catcherId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public static function findForCatcher(int $eventId, int $catcherId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT * FROM `captured_events` WHERE `id` = ? AND `catcher_endpoint_id` = ? LIMIT 1"
        );
        $stmt->execute([$eventId, $catcherId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function record(
        int $catcherId,
        string $method,
        ?string $pathInfo,
        array $queryParams,
        array $headersRedacted,
        ?string $body,
        ?string $contentType,
        int $bodySizeBytes,
        ?string $sourceIpHash
    ): int {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            "INSERT INTO `captured_events` (
                `catcher_endpoint_id`, `method`, `path_info`, `query_params`, `headers_redacted`, `body`, `content_type`, `body_size_bytes`, `source_ip_hash`, `received_at`
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $catcherId,
            strtoupper(trim($method)),
            $pathInfo,
            !empty($queryParams) ? json_encode($queryParams, JSON_UNESCAPED_SLASHES) : null,
            !empty($headersRedacted) ? json_encode($headersRedacted, JSON_UNESCAPED_SLASHES) : null,
            $body,
            $contentType,
            $bodySizeBytes,
            $sourceIpHash,
            $now,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function deleteForCatcher(int $eventId, int $catcherId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `captured_events` WHERE `id` = ? AND `catcher_endpoint_id` = ?");
        $stmt->execute([$eventId, $catcherId]);

        return $stmt->rowCount() > 0;
    }
}
