<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Models\AdminAuditLog;
use App\Models\Plan;
use App\Models\SystemSetting;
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

        // Outbound HTTP method breakdown (which types of requests are sent)
        $methodStmt = $pdo->query("SELECT UPPER(`method`) AS http_method, COUNT(*) AS cnt FROM `request_history` GROUP BY UPPER(`method`) ORDER BY cnt DESC");
        $methodDistribution = [];
        foreach ($methodStmt->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
            $methodDistribution[(string) $mRow['http_method']] = (int) $mRow['cnt'];
        }

        // Top active users by outbound request count (safe metadata only)
        $topUsersSql = "SELECT u.id, u.name, u.email, u.status,
                               COUNT(rh.id) AS outbound_count
                        FROM `users` u
                        INNER JOIN `request_history` rh ON rh.user_id = u.id
                        GROUP BY u.id, u.name, u.email, u.status
                        ORDER BY outbound_count DESC
                        LIMIT 5";
        $topUsers = $pdo->query($topUsersSql)->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($topUsers)) {
            $topIds = array_map(fn($r) => (int) $r['id'], $topUsers);
            $topMethodsMap = $this->getMethodBreakdownsForUsers($pdo, $topIds);
            foreach ($topUsers as &$tu) {
                $tu['outbound_count'] = (int) $tu['outbound_count'];
                $tu['method_breakdown'] = $topMethodsMap[(int) $tu['id']] ?? [];
            }
            unset($tu);
        }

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
            'platform_mode' => (new PlanService())->getPlatformMode(),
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
            'method_distribution' => $methodDistribution,
            'top_senders' => $topUsers,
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
        $sql = "SELECT u.id, u.name, u.email, u.role, u.status, u.plan_id, p.name AS plan_name, p.slug AS plan_slug,
                       u.created_at, u.last_login_at,
                       (SELECT COUNT(*) FROM `request_history` rh WHERE rh.user_id = u.id) AS outbound_count,
                       (SELECT COUNT(*) FROM `catcher_endpoints` ce WHERE ce.user_id = u.id) AS catcher_count,
                       (SELECT COUNT(*) FROM `captured_events` ev
                        INNER JOIN `catcher_endpoints` ce2 ON ce2.id = ev.catcher_endpoint_id
                        WHERE ce2.user_id = u.id) AS inbound_count
                FROM `users` u
                LEFT JOIN `plans` p ON p.id = u.plan_id
                WHERE {$whereClause}
                ORDER BY u.created_at DESC, u.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($users)) {
            $userIds = array_map(fn($u) => (int) $u['id'], $users);
            $methodMap = $this->getMethodBreakdownsForUsers($pdo, $userIds);

            foreach ($users as &$u) {
                $uid = (int) $u['id'];
                $u['outbound_count'] = (int) ($u['outbound_count'] ?? 0);
                $u['catcher_count'] = (int) ($u['catcher_count'] ?? 0);
                $u['inbound_count'] = (int) ($u['inbound_count'] ?? 0);
                $u['method_breakdown'] = $methodMap[$uid] ?? [];
            }
            unset($u);
        }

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

        $inboundStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM `captured_events` ev
             INNER JOIN `catcher_endpoints` ce ON ce.id = ev.catcher_endpoint_id
             WHERE ce.user_id = ?"
        );
        $inboundStmt->execute([$targetUserId]);
        $inboundEventsCount = (int) $inboundStmt->fetchColumn();

        // Outbound request types (HTTP methods)
        $methodMap = $this->getMethodBreakdownsForUsers($pdo, [$targetUserId]);
        $outboundMethods = $methodMap[$targetUserId] ?? [];

        // Inbound captured request types (HTTP methods)
        $inMethodStmt = $pdo->prepare(
            "SELECT UPPER(ev.method) AS http_method, COUNT(*) AS cnt
             FROM `captured_events` ev
             INNER JOIN `catcher_endpoints` ce ON ce.id = ev.catcher_endpoint_id
             WHERE ce.user_id = ?
             GROUP BY UPPER(ev.method)
             ORDER BY cnt DESC"
        );
        $inMethodStmt->execute([$targetUserId]);
        $inboundMethods = [];
        foreach ($inMethodStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $inboundMethods[(string) $row['http_method']] = (int) $row['cnt'];
        }

        // Status breakdown for user outbound requests
        $statusStmt = $pdo->prepare(
            "SELECT
                SUM(CASE WHEN `response_status` >= 200 AND `response_status` < 300 THEN 1 ELSE 0 END) AS s2xx,
                SUM(CASE WHEN `response_status` >= 400 AND `response_status` < 500 THEN 1 ELSE 0 END) AS s4xx,
                SUM(CASE WHEN `response_status` >= 500 AND `response_status` < 600 THEN 1 ELSE 0 END) AS s5xx,
                SUM(CASE WHEN `response_status` IS NULL OR `error_code` IS NOT NULL THEN 1 ELSE 0 END) AS errs
             FROM `request_history`
             WHERE `user_id` = ?"
        );
        $statusStmt->execute([$targetUserId]);
        $statusRow = $statusStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $planService = new PlanService();

        return [
            'user' => $user->toSafeArray(),
            'plan' => $planService->getEffectivePlanForUser($targetUserId),
            'all_plans' => Plan::all(true),
            'platform_mode' => $planService->getPlatformMode(),
            'aggregate_usage' => [
                'outbound_requests' => $outboundCount,
                'inbound_events' => $inboundEventsCount,
                'catchers' => $catcherCount,
                'collections' => $collectionCount,
            ],
            'request_types' => [
                'outbound' => $outboundMethods,
                'inbound' => $inboundMethods,
            ],
            'status_breakdown' => [
                '2xx' => (int) ($statusRow['s2xx'] ?? 0),
                '4xx' => (int) ($statusRow['s4xx'] ?? 0),
                '5xx' => (int) ($statusRow['s5xx'] ?? 0),
                'errors' => (int) ($statusRow['errs'] ?? 0),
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

    /**
     * Allow Super Admin to reset/change any user's password with audit logging.
     */
    public function changeUserPassword(int $adminUserId, int $targetUserId, string $newPassword): bool
    {
        if (mb_strlen($newPassword) < 8 || mb_strlen($newPassword) > 100) {
            throw new RuntimeException('New password must be between 8 and 100 characters.');
        }

        $target = User::findById($targetUserId);
        if (!$target) {
            throw new RuntimeException('Target user not found.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updated = User::update($targetUserId, ['password_hash' => $newHash]);

        if ($updated) {
            AdminAuditLog::log($adminUserId, 'user_password_changed', $targetUserId, [
                'target_email' => $target->email,
                'changed_by_admin' => true,
            ]);

            Logger::security('User password changed by Super Admin', [
                'admin_id' => $adminUserId,
                'target_id' => $targetUserId,
            ]);
        }

        return $updated;
    }

    /**
     * Aggregated outbound HTTP method counts per user ID (safe metadata only).
     */
    private function getMethodBreakdownsForUsers(PDO $pdo, array $userIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $userIds), fn($id) => $id > 0));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT `user_id`, UPPER(`method`) AS http_method, COUNT(*) AS cnt
             FROM `request_history`
             WHERE `user_id` IN ({$placeholders})
             GROUP BY `user_id`, UPPER(`method`)
             ORDER BY cnt DESC"
        );
        $stmt->execute($ids);

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $uid = (int) $row['user_id'];
            $map[$uid][(string) $row['http_method']] = (int) $row['cnt'];
        }

        return $map;
    }

    public function getAuditLogs(int $page = 1, int $perPage = 25): array
    {
        return AdminAuditLog::listLogs($page, $perPage);
    }

    public function getSmtpSettings(): array
    {
        return SystemSetting::getSafeSmtpConfig();
    }

    public function updateSmtpSettings(int $adminUserId, array $data): array
    {
        $enabled = !empty($data['enabled']);
        $host = trim((string) ($data['host'] ?? ''));
        $port = (int) ($data['port'] ?? 587);
        $encryption = (string) ($data['encryption'] ?? 'tls');
        $fromEmail = strtolower(trim((string) ($data['from_email'] ?? '')));

        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            throw new RuntimeException('Invalid SMTP encryption mode. Allowed: tls, ssl, none.');
        }

        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('SMTP port must be between 1 and 65535.');
        }

        if ($enabled) {
            if ($host === '') {
                throw new RuntimeException('SMTP Host is required when SMTP is enabled.');
            }
            if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('A valid Sender (From) Email address is required when SMTP is enabled.');
            }
        } elseif ($fromEmail !== '' && !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Sender (From) Email address format is invalid.');
        }

        SystemSetting::saveSmtpConfig($data, $adminUserId);

        AdminAuditLog::log($adminUserId, 'smtp_settings_updated', null, [
            'enabled' => $enabled,
            'host' => $host,
            'port' => $port,
            'encryption' => $encryption,
            'from_email' => $fromEmail,
            'send_welcome' => !empty($data['send_welcome']),
            'require_verification' => !empty($data['require_verification']),
        ]);

        Logger::security('SMTP settings updated by Super Admin', [
            'admin_id' => $adminUserId,
            'enabled' => $enabled,
            'host' => $host,
            'port' => $port,
            'from_email' => $fromEmail,
        ]);

        return SystemSetting::getSafeSmtpConfig();
    }

    public function testSmtpSettings(int $adminUserId, string $recipientEmail, ?array $overrideInput = null): array
    {
        $recipient = strtolower(trim($recipientEmail));
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Please enter a valid recipient email address for the test email.');
        }

        $stored = SystemSetting::getSmtpConfig();
        $testCfg = $stored;

        if ($overrideInput !== null) {
            $testCfg['host'] = trim((string) ($overrideInput['host'] ?? $stored['host']));
            $testCfg['port'] = (int) ($overrideInput['port'] ?? $stored['port']) ?: 587;
            $testCfg['encryption'] = (string) ($overrideInput['encryption'] ?? $stored['encryption']);
            $testCfg['username'] = trim((string) ($overrideInput['username'] ?? $stored['username']));
            $testCfg['from_email'] = strtolower(trim((string) ($overrideInput['from_email'] ?? $stored['from_email'])));
            $testCfg['from_name'] = trim((string) ($overrideInput['from_name'] ?? $stored['from_name'])) ?: 'WebhookLab';
            $testCfg['allow_self_signed'] = !empty($overrideInput['allow_self_signed']);

            if (isset($overrideInput['password']) && (string) $overrideInput['password'] !== '') {
                $testCfg['password'] = (string) $overrideInput['password'];
            }
        }

        $mailer = new MailerService();
        $result = $mailer->sendTestEmail($recipient, $testCfg);

        AdminAuditLog::log($adminUserId, 'smtp_test_executed', null, [
            'recipient' => $recipient,
            'host' => $testCfg['host'] ?? '',
            'port' => $testCfg['port'] ?? 0,
            'success' => $result['success'],
        ]);

        return $result;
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
