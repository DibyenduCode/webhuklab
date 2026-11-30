<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Models\AdminAuditLog;
use App\Models\User;
use PDO;
use RuntimeException;
use Throwable;

final class AdminService
{
    /**
     * Aggregate operational metrics for Super Admin.
     */
    public function getOverviewMetrics(): array
    {
        $pdo = Database::getConnection();

        // User stats
        $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
        $activeUsers = (int) $pdo->query("SELECT COUNT(*) FROM `users` WHERE `status` = 'active'")->fetchColumn();
        $suspendedUsers = (int) $pdo->query("SELECT COUNT(*) FROM `users` WHERE `status` = 'suspended'")->fetchColumn();

        // Request volume
        $totalOutbound = (int) $pdo->query("SELECT COUNT(*) FROM `request_history`")->fetchColumn();
        $totalInbound = (int) $pdo->query("SELECT COUNT(*) FROM `captured_events`")->fetchColumn();

        // Status code distribution
        $status2xx = (int) $pdo->query("SELECT COUNT(*) FROM `request_history` WHERE `response_status` >= 200 AND `response_status` < 300")->fetchColumn();
        $status4xx = (int) $pdo->query("SELECT COUNT(*) FROM `request_history` WHERE `response_status` >= 400 AND `response_status` < 500")->fetchColumn();
        $status5xx = (int) $pdo->query("SELECT COUNT(*) FROM `request_history` WHERE `response_status` >= 500 AND `response_status` < 600")->fetchColumn();
        $transportErrors = (int) $pdo->query("SELECT COUNT(*) FROM `request_history` WHERE `response_status` IS NULL OR `error_code` IS NOT NULL")->fetchColumn();

        // Database storage size calculation
        $dbName = Config::get('database.connections.mysql.database', 'webhooklab');
        $storageBytes = 0;
        try {
            $sizeStmt = $pdo->prepare(
                "SELECT SUM(data_length + index_length) AS db_size
                 FROM information_schema.tables
                 WHERE table_schema = ?"
            );
            $sizeStmt->execute([$dbName]);
            $storageBytes = (int) $sizeStmt->fetchColumn();
        } catch (Throwable $e) {
            $storageBytes = 0;
        }

        return [
            'users' => [
                'total' => $totalUsers,
                'active' => $activeUsers,
                'suspended' => $suspendedUsers,
            ],
            'volume' => [
                'total_outbound' => $totalOutbound,
                'total_inbound' => $totalInbound,
                'total_activity' => $totalOutbound + $totalInbound,
            ],
            'status_distribution' => [
                '2xx' => $status2xx,
                '4xx' => $status4xx,
                '5xx' => $status5xx,
                'transport_errors' => $transportErrors,
            ],
            'storage' => [
                'bytes' => $storageBytes,
                'formatted' => $this->formatBytes($storageBytes),
            ],
        ];
    }

    /**
     * Retrieve paginated user list with aggregate counts.
     */
    public function getUsers(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::getConnection();
        $conditions = ['1=1'];
        $params = [];

        if (!empty($filters['status']) && in_array($filters['status'], ['active', 'suspended', 'pending'], true)) {
            $conditions[] = 'u.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['keyword'])) {
            $kw = '%' . trim((string) $filters['keyword']) . '%';
            $conditions[] = '(u.name LIKE ? OR u.email LIKE ?)';
            $params[] = $kw;
            $params[] = $kw;
        }

        $whereClause = implode(' AND ', $conditions);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `users` u WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min($perPage, 100));
        $totalPages = (int) ceil($total / $perPage);
        $page = max(1, min($page, max(1, $totalPages)));
        $offset = ($page - 1) * $perPage;

        // Query only safe user metadata and aggregate counts - NEVER expose payloads or secrets!
        $sql = "SELECT u.id, u.name, u.email, u.role, u.status, u.created_at, u.last_login_at,
                       (SELECT COUNT(*) FROM `request_history` rh WHERE rh.user_id = u.id) AS outbound_count,
                       (SELECT COUNT(*) FROM `catcher_endpoints` ce WHERE ce.user_id = u.id) AS catcher_count
                FROM `users` u
                WHERE {$whereClause}
                ORDER BY u.created_at DESC, u.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $users,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Retrieve single user details and aggregate metrics (privacy compliant).
     */
    public function getUserDetail(int $targetUserId): array
    {
        $user = User::findById($targetUserId);
        if (!$user) {
            throw new RuntimeException('User not found.');
        }

        $pdo = Database::getConnection();

        $outboundCount = (int) $pdo->query("SELECT COUNT(*) FROM `request_history` WHERE `user_id` = {$targetUserId}")->fetchColumn();
        $catcherCount = (int) $pdo->query("SELECT COUNT(*) FROM `catcher_endpoints` WHERE `user_id` = {$targetUserId}")->fetchColumn();
        $collectionCount = (int) $pdo->query("SELECT COUNT(*) FROM `collections` WHERE `user_id` = {$targetUserId}")->fetchColumn();

        return [
            'user' => $user->toSafeArray(),
            'aggregate_usage' => [
                'outbound_requests' => $outboundCount,
                'catchers' => $catcherCount,
                'collections' => $collectionCount,
            ],
        ];
    }

    /**
     * Suspend or Reactivate a user account with audit logging.
     */
    public function setUserStatus(int $adminUserId, int $targetUserId, string $newStatus): bool
    {
        if ($adminUserId === $targetUserId) {
            throw new RuntimeException('Super Admins cannot change their own account status.');
        }

        if (!in_array($newStatus, ['active', 'suspended'], true)) {
            throw new RuntimeException('Invalid user status.');
        }

        $target = User::findById($targetUserId);
        if (!$target) {
            throw new RuntimeException('Target user not found.');
        }

        $updated = User::update($targetUserId, ['status' => $newStatus]);

        if ($updated) {
            $action = $newStatus === 'suspended' ? 'user_suspended' : 'user_reactivated';
            AdminAuditLog::log($adminUserId, $action, $targetUserId, [
                'target_email' => $target->email,
                'previous_status' => $target->status,
                'new_status' => $newStatus,
            ]);

            Logger::security("User status changed by admin", [
                'admin_id' => $adminUserId,
                'target_id' => $targetUserId,
                'action' => $action,
            ]);
        }

        return $updated;
    }

    public function getAuditLogs(int $page = 1, int $perPage = 25): array
    {
        return AdminAuditLog::listLogs($page, $perPage);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return round($bytes / 1048576, 2) . ' MB';
    }
}
