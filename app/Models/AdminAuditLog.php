<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class AdminAuditLog
{
    public static function log(int $adminUserId, string $action, ?int $targetUserId = null, ?array $metadataSafe = null): int
    {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        // Sanitize metadata to never include secrets
        $sanitized = self::sanitizeMetadata($metadataSafe ?? []);

        $stmt = $pdo->prepare(
            "INSERT INTO `admin_audit_logs` (`admin_user_id`, `action`, `target_user_id`, `metadata_safe`, `created_at`)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $adminUserId,
            trim($action),
            $targetUserId,
            !empty($sanitized) ? json_encode($sanitized, JSON_UNESCAPED_SLASHES) : null,
            $now,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function listLogs(int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::getConnection();

        $countStmt = $pdo->query("SELECT COUNT(*) FROM `admin_audit_logs`");
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min($perPage, 100));
        $totalPages = (int) ceil($total / $perPage);
        $page = max(1, min($page, max(1, $totalPages)));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT al.*, u.email as admin_email, target.email as target_email
                FROM `admin_audit_logs` al
                LEFT JOIN `users` u ON al.admin_user_id = u.id
                LEFT JOIN `users` target ON al.target_user_id = target.id
                ORDER BY al.created_at DESC, al.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->query($sql);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    private static function sanitizeMetadata(array $metadata): array
    {
        $blockedKeys = ['password', 'token', 'secret', 'auth', 'authorization', 'cookie', 'body', 'payload'];
        $clean = [];

        foreach ($metadata as $k => $v) {
            if (in_array(strtolower((string) $k), $blockedKeys, true)) {
                continue;
            }
            if (is_array($v)) {
                $clean[$k] = self::sanitizeMetadata($v);
            } else {
                $clean[$k] = $v;
            }
        }

        return $clean;
    }
}
