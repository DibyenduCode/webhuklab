<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\AdminAuditLog;
use App\Models\Plan;
use App\Models\SystemSetting;
use App\Models\User;
use RuntimeException;

final class PlanService
{
    public const SETTING_MODE_KEY = 'platform_pricing_mode';
    public const MODE_FREE = 'free';
    public const MODE_PAID = 'paid';

    public function getPlatformMode(): string
    {
        $val = SystemSetting::get(self::SETTING_MODE_KEY, self::MODE_FREE);
        return $val === self::MODE_PAID ? self::MODE_PAID : self::MODE_FREE;
    }

    public function isPaidMode(): bool
    {
        return $this->getPlatformMode() === self::MODE_PAID;
    }

    public function setPlatformMode(int $adminUserId, string $mode): string
    {
        $normalized = strtolower(trim($mode));
        if (!in_array($normalized, [self::MODE_FREE, self::MODE_PAID], true)) {
            throw new RuntimeException('Invalid platform pricing mode. Must be "free" or "paid".');
        }

        $previous = $this->getPlatformMode();
        SystemSetting::set(self::SETTING_MODE_KEY, $normalized, false, $adminUserId);

        AdminAuditLog::log($adminUserId, 'platform_mode_changed', null, [
            'previous_mode' => $previous,
            'new_mode' => $normalized,
        ]);

        Logger::security('Platform pricing mode changed by Super Admin', [
            'admin_id' => $adminUserId,
            'previous_mode' => $previous,
            'new_mode' => $normalized,
        ]);

        return $normalized;
    }

    public function getEffectivePlanForUser(int $userId): ?array
    {
        $user = User::findById($userId);
        if (!$user) {
            return Plan::getDefaultPlan();
        }

        if ($user->plan_id !== null) {
            $assigned = Plan::findById($user->plan_id);
            if ($assigned && !empty($assigned['is_active'])) {
                return $assigned;
            }
        }

        return Plan::getDefaultPlan();
    }

    public function getUserQuotaSummary(int $userId): array
    {
        $mode = $this->getPlatformMode();
        $pdo = Database::getConnection();

        $monthStart = gmdate('Y-m-01 00:00:00');
        $outStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM `request_history` WHERE `user_id` = ? AND `created_at` >= ?"
        );
        $outStmt->execute([$userId, $monthStart]);
        $monthlyOutbound = (int) $outStmt->fetchColumn();

        $catStmt = $pdo->prepare("SELECT COUNT(*) FROM `catcher_endpoints` WHERE `user_id` = ?");
        $catStmt->execute([$userId]);
        $catchersCount = (int) $catStmt->fetchColumn();

        $savedStmt = $pdo->prepare("SELECT COUNT(*) FROM `saved_requests` WHERE `user_id` = ?");
        $savedStmt->execute([$userId]);
        $savedCount = (int) $savedStmt->fetchColumn();

        $plan = $this->getEffectivePlanForUser($userId);

        return [
            'mode' => $mode,
            'is_paid' => $mode === self::MODE_PAID,
            'plan' => $plan,
            'usage' => [
                'monthly_outbound' => $monthlyOutbound,
                'catchers' => $catchersCount,
                'saved_requests' => $savedCount,
            ],
        ];
    }

    public function assertCanExecuteOutbound(int $userId): void
    {
        if (!$this->isPaidMode()) {
            return;
        }

        $summary = $this->getUserQuotaSummary($userId);
        $plan = $summary['plan'];
        if (!$plan) {
            return;
        }

        $limit = (int) ($plan['monthly_outbound_limit'] ?? -1);
        $used = (int) ($summary['usage']['monthly_outbound'] ?? 0);

        if ($limit >= 0 && $used >= $limit) {
            throw new RuntimeException(
                "Monthly outbound request limit ({$limit}) reached on your {$plan['name']} plan. Please contact the administrator to upgrade."
            );
        }
    }

    public function assertCanCreateCatcher(int $userId): void
    {
        if (!$this->isPaidMode()) {
            return;
        }

        $summary = $this->getUserQuotaSummary($userId);
        $plan = $summary['plan'];
        if (!$plan) {
            return;
        }

        $limit = (int) ($plan['max_catchers'] ?? -1);
        $used = (int) ($summary['usage']['catchers'] ?? 0);

        if ($limit >= 0 && $used >= $limit) {
            throw new RuntimeException(
                "Maximum catcher endpoint limit ({$limit}) reached on your {$plan['name']} plan."
            );
        }
    }

    public function assertCanCreateSavedRequest(int $userId): void
    {
        if (!$this->isPaidMode()) {
            return;
        }

        $summary = $this->getUserQuotaSummary($userId);
        $plan = $summary['plan'];
        if (!$plan) {
            return;
        }

        $limit = (int) ($plan['max_saved_requests'] ?? -1);
        $used = (int) ($summary['usage']['saved_requests'] ?? 0);

        if ($limit >= 0 && $used >= $limit) {
            throw new RuntimeException(
                "Maximum saved requests limit ({$limit}) reached on your {$plan['name']} plan."
            );
        }
    }

    public function assignUserPlan(int $adminUserId, int $targetUserId, ?int $planId): bool
    {
        $target = User::findById($targetUserId);
        if (!$target) {
            throw new RuntimeException('Target user not found.');
        }

        $planName = 'Default Starter';
        if ($planId !== null && $planId > 0) {
            $plan = Plan::findById($planId);
            if (!$plan) {
                throw new RuntimeException('Selected plan not found.');
            }
            $planName = $plan['name'];
        } else {
            $planId = null;
        }

        $updated = User::update($targetUserId, [
            'plan_id' => $planId,
            'plan_assigned_at' => $planId !== null ? gmdate('Y-m-d H:i:s') : null,
        ]);

        if ($updated) {
            AdminAuditLog::log($adminUserId, 'user_plan_assigned', $targetUserId, [
                'target_email' => $target->email,
                'plan_id' => $planId,
                'plan_name' => $planName,
            ]);

            Logger::security('User subscription plan updated by Super Admin', [
                'admin_id' => $adminUserId,
                'target_id' => $targetUserId,
                'plan_id' => $planId,
            ]);
        }

        return $updated;
    }
}
