<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AdminService;
use Throwable;

final class AdminController extends Controller
{
    private AdminService $adminService;

    public function __construct(?AdminService $adminService = null)
    {
        $this->adminService = $adminService ?? new AdminService();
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
}
