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

        try {
            $data = $this->adminService->getUserDetail($targetUserId);
            return $this->view('admin/user_detail', [
                'pageTitle' => 'User Account #' . $targetUserId,
                'user' => $request->getUser(),
                'targetUser' => $data['user'],
                'aggregateUsage' => $data['aggregate_usage'],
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

    public function apiAuditLogs(Request $request): Response
    {
        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 25);
        $logs = $this->adminService->getAuditLogs($page, $perPage);

        return $this->success($logs, 'Audit logs retrieved');
    }
}
