<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\AdminAuditLog;
use App\Models\Plan;
use App\Services\AdminService;
use App\Services\PlanService;
use Throwable;

final class AdminController extends Controller
{
    private AdminService $adminService;
    private PlanService $planService;

    public function __construct(?AdminService $adminService = null, ?PlanService $planService = null)
    {
        $this->adminService = $adminService ?? new AdminService();
        $this->planService = $planService ?? new PlanService();
    }

    public function showOverview(Request $request): Response
    {
        $metrics = $this->adminService->getOverviewMetrics();

        return $this->view('admin/overview', [
            'pageTitle' => 'Super Admin Overview',
            'user' => $request->getUser(),
            'metrics' => $metrics,
        ]);
    }

    public function showUsers(Request $request): Response
    {
        $page = (int) $request->query('page', 1);
        $filters = [
            'status' => $request->query('status'),
            'keyword' => $request->query('keyword'),
        ];

        $usersData = $this->adminService->getUsers($filters, $page, 20);

        return $this->view('admin/users', [
            'pageTitle' => 'User Management',
            'user' => $request->getUser(),
            'users' => $usersData['items'],
            'total' => $usersData['total'],
            'page' => $usersData['page'],
            'totalPages' => $usersData['total_pages'],
            'filters' => $filters,
            'platformMode' => $this->planService->getPlatformMode(),
        ]);
    }

    public function showUserDetail(Request $request): Response
    {
        $targetUserId = (int) $request->param('id');
        $errors = $_SESSION['_flash_errors'] ?? [];
        $successMsg = $_SESSION['_flash_success'] ?? null;
        $errorMsg = $_SESSION['_flash_error'] ?? null;
        unset($_SESSION['_flash_errors'], $_SESSION['_flash_success'], $_SESSION['_flash_error']);

        try {
            $data = $this->adminService->getUserDetail($targetUserId);
            return $this->view('admin/user_detail', [
                'pageTitle' => 'User Account #' . $targetUserId,
                'user' => $request->getUser(),
                'targetUser' => $data['user'],
                'userPlan' => $data['plan'] ?? null,
                'allPlans' => $data['all_plans'] ?? [],
                'platformMode' => $data['platform_mode'] ?? 'free',
                'aggregateUsage' => $data['aggregate_usage'],
                'requestTypes' => $data['request_types'] ?? ['outbound' => [], 'inbound' => []],
                'statusBreakdown' => $data['status_breakdown'] ?? ['2xx' => 0, '4xx' => 0, '5xx' => 0, 'errors' => 0],
                'errors' => $errors,
                'successMsg' => $successMsg,
                'errorMsg' => $errorMsg,
            ]);
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = 'User not found.';
            return $this->redirect(Config::get('app.url') . '/admin/users');
        }
    }

    public function updateStatus(Request $request): Response
    {
        $admin = $request->getUser();
        $targetUserId = (int) $request->param('id');
        $newStatus = (string) $request->input('status');

        try {
            $this->adminService->setUserStatus($admin->id, $targetUserId, $newStatus);
            $_SESSION['_flash_success'] = 'User status updated to ' . ucfirst($newStatus) . '.';
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/admin/users');
    }

    public function changeUserPassword(Request $request): Response
    {
        $admin = $request->getUser();
        $targetUserId = (int) $request->param('id');

        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');

        if ($password !== $confirm) {
            $_SESSION['_flash_errors'] = ['password' => ['Password confirmation does not match.']];
            return $this->redirect(Config::get('app.url') . '/admin/users/' . $targetUserId);
        }

        try {
            $this->adminService->changeUserPassword($admin->id, $targetUserId, $password);
            $_SESSION['_flash_success'] = 'User password has been updated successfully.';
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['password' => [$e->getMessage()]];
        }

        return $this->redirect(Config::get('app.url') . '/admin/users/' . $targetUserId);
    }

    public function assignUserPlan(Request $request): Response
    {
        $admin = $request->getUser();
        $targetUserId = (int) $request->param('id');
        $planIdRaw = $request->input('plan_id');
        $planId = ($planIdRaw !== null && $planIdRaw !== '') ? (int) $planIdRaw : null;

        try {
            $this->planService->assignUserPlan($admin->id, $targetUserId, $planId);
            $_SESSION['_flash_success'] = 'User subscription plan updated successfully.';
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/admin/users/' . $targetUserId);
    }

    public function showPlans(Request $request): Response
    {
        $plans = Plan::all(false);
        $mode = $this->planService->getPlatformMode();
        $successMsg = $_SESSION['_flash_success'] ?? null;
        $errorMsg = $_SESSION['_flash_error'] ?? null;
        unset($_SESSION['_flash_success'], $_SESSION['_flash_error']);

        return $this->view('admin/plans', [
            'pageTitle' => 'Platform Mode & Plans',
            'user' => $request->getUser(),
            'platformMode' => $mode,
            'plans' => $plans,
            'successMsg' => $successMsg,
            'errorMsg' => $errorMsg,
        ]);
    }

    public function updatePlatformMode(Request $request): Response
    {
        $admin = $request->getUser();
        $mode = (string) $request->input('mode', 'free');

        try {
            $newMode = $this->planService->setPlatformMode($admin->id, $mode);
            $_SESSION['_flash_success'] = $newMode === PlanService::MODE_PAID
                ? 'Platform switched to Paid with Plans mode. Plan quotas are now enforced.'
                : 'Platform switched to Fully Free mode. All users now enjoy unlimited access.';
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/admin/plans');
    }

    public function createPlan(Request $request): Response
    {
        $admin = $request->getUser();
        try {
            $plan = Plan::create([
                'name' => (string) $request->input('name', ''),
                'slug' => (string) $request->input('slug', ''),
                'description' => (string) $request->input('description', ''),
                'price_monthly' => (float) $request->input('price_monthly', 0),
                'monthly_outbound_limit' => (int) $request->input('monthly_outbound_limit', 100),
                'max_catchers' => (int) $request->input('max_catchers', 2),
                'max_saved_requests' => (int) $request->input('max_saved_requests', 10),
                'is_default' => (bool) $request->input('is_default', false),
                'is_active' => true,
            ]);

            AdminAuditLog::log($admin->id, 'plan_created', null, [
                'plan_id' => $plan['id'] ?? null,
                'slug' => $plan['slug'] ?? '',
                'price_monthly' => $plan['price_monthly'] ?? 0,
            ]);

            $_SESSION['_flash_success'] = "Plan '{$plan['name']}' created successfully.";
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/admin/plans');
    }

    public function updatePlan(Request $request): Response
    {
        $admin = $request->getUser();
        $planId = (int) $request->param('id');

        try {
            Plan::update($planId, [
                'name' => (string) $request->input('name', ''),
                'description' => (string) $request->input('description', ''),
                'price_monthly' => (float) $request->input('price_monthly', 0),
                'monthly_outbound_limit' => (int) $request->input('monthly_outbound_limit', 100),
                'max_catchers' => (int) $request->input('max_catchers', 2),
                'max_saved_requests' => (int) $request->input('max_saved_requests', 10),
                'is_default' => (bool) $request->input('is_default', false),
                'is_active' => (bool) $request->input('is_active', false),
            ]);

            AdminAuditLog::log($admin->id, 'plan_updated', null, [
                'plan_id' => $planId,
                'name' => (string) $request->input('name', ''),
                'price_monthly' => (float) $request->input('price_monthly', 0),
            ]);

            $_SESSION['_flash_success'] = 'Plan configuration updated.';
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/admin/plans');
    }

    public function deletePlan(Request $request): Response
    {
        $admin = $request->getUser();
        $planId = (int) $request->param('id');

        try {
            Plan::delete($planId);
            AdminAuditLog::log($admin->id, 'plan_deleted', null, ['plan_id' => $planId]);
            $_SESSION['_flash_success'] = 'Plan deleted.';
        } catch (Throwable $e) {
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/admin/plans');
    }

    public function showAuditLogs(Request $request): Response
    {
        $page = (int) $request->query('page', 1);
        $logsData = $this->adminService->getAuditLogs($page, 25);

        return $this->view('admin/audit_logs', [
            'pageTitle' => 'Super Admin Audit Logs',
            'user' => $request->getUser(),
            'logs' => $logsData['items'],
            'total' => $logsData['total'],
            'page' => $logsData['page'],
            'totalPages' => $logsData['total_pages'],
        ]);
    }

    public function showSmtpSettings(Request $request): Response
    {
        $smtp = $this->adminService->getSmtpSettings();
        $errors = $_SESSION['_flash_errors'] ?? [];
        $successMsg = $_SESSION['_flash_success'] ?? null;
        $errorMsg = $_SESSION['_flash_error'] ?? null;
        unset($_SESSION['_flash_errors'], $_SESSION['_flash_success'], $_SESSION['_flash_error']);

        $admin = $request->getUser();

        return $this->view('admin/smtp', [
            'pageTitle' => 'SMTP & Email Setup',
            'user' => $admin,
            'adminEmail' => $admin ? $admin->email : '',
            'smtp' => $smtp,
            'errors' => $errors,
            'successMsg' => $successMsg,
            'errorMsg' => $errorMsg,
        ]);
    }

    public function saveSmtpSettings(Request $request): Response
    {
        $admin = $request->getUser();
        $data = [
            'enabled' => (bool) $request->input('enabled', false),
            'host' => (string) $request->input('host', ''),
            'port' => (int) $request->input('port', 587),
            'encryption' => (string) $request->input('encryption', 'tls'),
            'username' => (string) $request->input('username', ''),
            'password' => (string) $request->input('password', ''),
            'clear_password' => (bool) $request->input('clear_password', false),
            'from_email' => (string) $request->input('from_email', ''),
            'from_name' => (string) $request->input('from_name', 'WebhookLab'),
            'send_welcome' => (bool) $request->input('send_welcome', false),
            'require_verification' => (bool) $request->input('require_verification', false),
            'allow_self_signed' => (bool) $request->input('allow_self_signed', false),
        ];

        try {
            $this->adminService->updateSmtpSettings($admin->id, $data);
            $_SESSION['_flash_success'] = 'SMTP configuration saved securely.';
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['smtp' => [$e->getMessage()]];
        }

        return $this->redirect(Config::get('app.url') . '/admin/smtp');
    }

    public function testSmtpSettings(Request $request): Response
    {
        $admin = $request->getUser();
        $recipient = (string) $request->input('test_email', $admin->email ?? '');

        $override = null;
        if ($request->input('host') !== null) {
            $override = [
                'host' => (string) $request->input('host', ''),
                'port' => (int) $request->input('port', 587),
                'encryption' => (string) $request->input('encryption', 'tls'),
                'username' => (string) $request->input('username', ''),
                'password' => (string) $request->input('password', ''),
                'from_email' => (string) $request->input('from_email', ''),
                'from_name' => (string) $request->input('from_name', 'WebhookLab'),
                'allow_self_signed' => (bool) $request->input('allow_self_signed', false),
            ];
        }

        try {
            $result = $this->adminService->testSmtpSettings($admin->id, $recipient, $override);
            if ($request->isJson() || $request->isAjax()) {
                return $result['success']
                    ? $this->success($result, $result['message'])
                    : $this->error($result['message'], 'SMTP_TEST_FAILED', 422);
            }

            if ($result['success']) {
                $_SESSION['_flash_success'] = $result['message'];
            } else {
                $_SESSION['_flash_error'] = 'SMTP test failed: ' . $result['message'];
            }
        } catch (Throwable $e) {
            if ($request->isJson() || $request->isAjax()) {
                return $this->error($e->getMessage(), 'SMTP_TEST_ERROR', 422);
            }
            $_SESSION['_flash_error'] = $e->getMessage();
        }

        return $this->redirect(Config::get('app.url') . '/admin/smtp');
    }

    // --- API Endpoints ---

    public function apiOverview(Request $request): Response
    {
        $metrics = $this->adminService->getOverviewMetrics();
        return $this->success($metrics, 'Overview metrics retrieved');
    }

    public function apiUsers(Request $request): Response
    {
        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 25);
        $filters = [
            'status' => $request->query('status'),
            'keyword' => $request->query('keyword'),
        ];

        $users = $this->adminService->getUsers($filters, $page, $perPage);
        return $this->success($users, 'Users retrieved');
    }

    public function apiUserDetail(Request $request): Response
    {
        $targetUserId = (int) $request->param('id');

        try {
            $data = $this->adminService->getUserDetail($targetUserId);
            return $this->success($data, 'User detail retrieved');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'NOT_FOUND', 404);
        }
    }

    public function apiUpdateStatus(Request $request): Response
    {
        $admin = $request->getUser();
        $targetUserId = (int) $request->param('id');
        $newStatus = (string) $request->input('status');

        try {
            $this->adminService->setUserStatus($admin->id, $targetUserId, $newStatus);
            return $this->success(null, 'User status updated');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'STATUS_UPDATE_FAILED', 422);
        }
    }

    public function apiChangeUserPassword(Request $request): Response
    {
        $admin = $request->getUser();
        $targetUserId = (int) $request->param('id');
        $newPassword = (string) $request->input('password', '');

        try {
            $this->adminService->changeUserPassword($admin->id, $targetUserId, $newPassword);
            return $this->success(null, 'User password updated');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'PASSWORD_UPDATE_FAILED', 422);
        }
    }

    public function apiAuditLogs(Request $request): Response
    {
        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 25);
        $logs = $this->adminService->getAuditLogs($page, $perPage);

        return $this->success($logs, 'Audit logs retrieved');
    }

    public function apiGetSmtpSettings(Request $request): Response
    {
        return $this->success($this->adminService->getSmtpSettings(), 'SMTP settings retrieved');
    }

    public function apiSaveSmtpSettings(Request $request): Response
    {
        $admin = $request->getUser();
        $data = [
            'enabled' => (bool) $request->input('enabled', false),
            'host' => (string) $request->input('host', ''),
            'port' => (int) $request->input('port', 587),
            'encryption' => (string) $request->input('encryption', 'tls'),
            'username' => (string) $request->input('username', ''),
            'password' => (string) $request->input('password', ''),
            'clear_password' => (bool) $request->input('clear_password', false),
            'from_email' => (string) $request->input('from_email', ''),
            'from_name' => (string) $request->input('from_name', 'WebhookLab'),
            'send_welcome' => (bool) $request->input('send_welcome', true),
            'require_verification' => (bool) $request->input('require_verification', false),
            'allow_self_signed' => (bool) $request->input('allow_self_signed', false),
        ];

        try {
            $saved = $this->adminService->updateSmtpSettings($admin->id, $data);
            return $this->success($saved, 'SMTP settings saved');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'SMTP_SAVE_FAILED', 422);
        }
    }

    public function apiTestSmtpSettings(Request $request): Response
    {
        $admin = $request->getUser();
        $recipient = (string) $request->input('test_email', $admin->email ?? '');

        try {
            $result = $this->adminService->testSmtpSettings($admin->id, $recipient);
            return $result['success']
                ? $this->success($result, $result['message'])
                : $this->error($result['message'], 'SMTP_TEST_FAILED', 422);
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'SMTP_TEST_FAILED', 422);
        }
    }

    public function apiListPlans(Request $request): Response
    {
        return $this->success([
            'platform_mode' => $this->planService->getPlatformMode(),
            'plans' => Plan::all(false),
        ], 'Platform pricing mode and plans retrieved');
    }

    public function apiSetPlatformMode(Request $request): Response
    {
        $admin = $request->getUser();
        $mode = (string) $request->input('mode', 'free');

        try {
            $newMode = $this->planService->setPlatformMode($admin->id, $mode);
            return $this->success(['platform_mode' => $newMode], 'Platform mode updated');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'MODE_UPDATE_FAILED', 422);
        }
    }

    public function apiCreatePlan(Request $request): Response
    {
        $admin = $request->getUser();
        try {
            $plan = Plan::create($request->all());
            AdminAuditLog::log($admin->id, 'plan_created', null, ['plan_id' => $plan['id'], 'slug' => $plan['slug']]);
            return $this->success($plan, 'Plan created', 201);
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'PLAN_CREATE_FAILED', 422);
        }
    }

    public function apiAssignUserPlan(Request $request): Response
    {
        $admin = $request->getUser();
        $targetUserId = (int) $request->param('id');
        $planId = $request->input('plan_id') !== null ? (int) $request->input('plan_id') : null;

        try {
            $this->planService->assignUserPlan($admin->id, $targetUserId, $planId);
            return $this->success(null, 'User plan updated');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'PLAN_ASSIGN_FAILED', 422);
        }
    }
}
