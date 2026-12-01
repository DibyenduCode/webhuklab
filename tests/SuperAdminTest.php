<?php

declare(strict_types=1);

namespace Tests;

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');
\App\Core\View::init($baseDir . 'app/Views');

use App\Controllers\AdminController;
use App\Controllers\SettingsController;
use App\Core\Database;
use App\Core\Request;
use App\Middleware\AdminMiddleware;
use App\Middleware\UserOnlyMiddleware;
use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\AdminService;
use App\Services\AuthService;
use PDO;
use Throwable;

final class SuperAdminTest
{
    private int $passed = 0;
    private int $failed = 0;
    private AuthService $auth;
    private AdminService $adminService;

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->adminService = new AdminService();
    }

    public function run(): void
    {
        echo "=== Running Super Admin & Security Tests ===\n";

        $users = $this->setupTestUsers();
        $admin = $users['admin'];
        $regularUser = $users['user'];

        $this->testAdminMiddlewareAccessControl($admin, $regularUser);
        $this->testUserOnlyMiddlewareSeparation($admin, $regularUser);
        $this->testOverviewMetrics();
        $this->testUserListAndFilters($admin, $regularUser);
        $this->testUserDetailAndAggregateUsage($regularUser);
        $this->testUserStatusToggleAndSelfLockoutPrevention($admin, $regularUser);
        $this->testAdminChangeUserPassword($admin, $regularUser);
        $this->testAuditLogging($admin, $regularUser);
        $this->testZeroPayloadPrivacyGuarantee($regularUser);
        $this->testAdminControllerViews($admin);

        echo "\nTests Complete: {$this->passed} Passed, {$this->failed} Failed\n";
        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function setupTestUsers(): array
    {
        $adminEmail = 'admin_test_' . time() . '@example.com';
        $userEmail = 'user_test_' . time() . '@example.com';

        $admin = $this->auth->register('Super Admin Test', $adminEmail, 'AdminPass1234!', 'AdminPass1234!');
        // Elevate to super_admin
        User::update($admin->id, ['role' => 'super_admin']);
        $admin = User::findById($admin->id);

        $regularUser = $this->auth->register('Regular Test User', $userEmail, 'UserPass1234!', 'UserPass1234!');

        return [
            'admin' => $admin,
            'user' => $regularUser,
        ];
    }

    private function testAdminMiddlewareAccessControl(User $admin, User $regularUser): void
    {
        $middleware = new AdminMiddleware();

        // 1. Guest access (no session)
        $_SESSION = [];
        $request = new Request([], [], [], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin']);
        $response = $middleware->handle($request, fn() => (new \App\Core\Response())->text('OK'));
        $this->assert($response->getStatusCode() === 403, 'AdminMiddleware blocks unauthenticated guest access with 403');

        // 2. Regular user access
        $_SESSION['user_id'] = $regularUser->id;
        $_SESSION['user_role'] = $regularUser->role; // 'user'
        $response = $middleware->handle($request, fn() => (new \App\Core\Response())->text('OK'));
        $this->assert($response->getStatusCode() === 403, 'AdminMiddleware blocks non-admin users with 403');

        // 3. Regular user API request (JSON)
        $jsonRequest = new Request([], [], [], [], [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/api/admin/overview',
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $response = $middleware->handle($jsonRequest, fn() => (new \App\Core\Response())->text('OK'));
        $this->assert($response->getStatusCode() === 403, 'AdminMiddleware returns JSON error 403 for API requests');

        // 4. Super Admin access
        $_SESSION['user_id'] = $admin->id;
        $_SESSION['user_role'] = 'super_admin';
        $response = $middleware->handle($request, fn() => (new \App\Core\Response())->text('ADMIN_OK'));
        $this->assert($response->getStatusCode() === 200 && $response->getBody() === 'ADMIN_OK', 'AdminMiddleware allows super_admin access');
    }

    private function testUserOnlyMiddlewareSeparation(User $admin, User $regularUser): void
    {
        $middleware = new UserOnlyMiddleware();

        // 1. Super Admin blocked from user web workspace -> redirected to /admin
        $_SESSION['user_id'] = $admin->id;
        $_SESSION['user_role'] = 'super_admin';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/dashboard';
        unset($_SERVER['CONTENT_TYPE'], $_SERVER['HTTP_X_REQUESTED_WITH']);
        $webReq = new Request();
        $webReq->setUser($admin);
        $resp = $middleware->handle($webReq, fn() => (new \App\Core\Response())->text('USER_DASHBOARD'));
        $this->assert($resp->getStatusCode() === 302, 'UserOnlyMiddleware redirects super_admin away from user workspace');

        // 2. Super Admin blocked from user API routes -> 403 JSON
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/api/requests/execute';
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $apiReq = new Request();
        $apiReq->setUser($admin);
        $apiResp = $middleware->handle($apiReq, fn() => (new \App\Core\Response())->text('OK'));
        $this->assert($apiResp->getStatusCode() === 403, 'UserOnlyMiddleware blocks super_admin from user API routes with 403');
        unset($_SERVER['CONTENT_TYPE']);

        // 3. Regular user permitted
        $_SESSION['user_id'] = $regularUser->id;
        $_SESSION['user_role'] = 'user';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/dashboard';
        $webReq = new Request();
        $webReq->setUser($regularUser);
        $okResp = $middleware->handle($webReq, fn() => (new \App\Core\Response())->text('USER_DASHBOARD'));
        $this->assert($okResp->getStatusCode() === 200 && $okResp->getBody() === 'USER_DASHBOARD', 'UserOnlyMiddleware permits regular user access');
    }

    private function testAdminChangeUserPassword(User $admin, User $regularUser): void
    {
        // Reject short password
        $rejectedShort = false;
        try {
            $this->adminService->changeUserPassword($admin->id, $regularUser->id, 'short');
        } catch (Throwable $e) {
            $rejectedShort = true;
        }
        $this->assert($rejectedShort, 'AdminService::changeUserPassword rejects passwords shorter than 8 characters');

        // Valid password change
        $newSecret = 'AdminChangedPass789!';
        $changed = $this->adminService->changeUserPassword($admin->id, $regularUser->id, $newSecret);
        $this->assert($changed, 'AdminService::changeUserPassword updates target user password');

        $reloaded = User::findById($regularUser->id);
        $this->assert(password_verify($newSecret, $reloaded->password_hash), 'Target user can verify new admin-set password');

        $logs = $this->adminService->getAuditLogs(1, 5);
        $latest = $logs['items'][0] ?? [];
        $this->assert(($latest['action'] ?? '') === 'user_password_changed', 'Password change logged in AdminAuditLog');
        $this->assert(!str_contains(json_encode($logs), $newSecret), 'AdminAuditLog never stores plaintext password');
    }

    private function testOverviewMetrics(): void
    {
        $metrics = $this->adminService->getOverviewMetrics();

        $this->assert(isset($metrics['users']['total']), 'Metrics has total users count');
        $this->assert(isset($metrics['users']['active']), 'Metrics has active users count');
        $this->assert(isset($metrics['users']['suspended']), 'Metrics has suspended users count');
        $this->assert(isset($metrics['volume']['total_outbound']), 'Metrics has total outbound volume');
        $this->assert(isset($metrics['volume']['total_inbound']), 'Metrics has total inbound volume');
        $this->assert(isset($metrics['status_distribution']['2xx']), 'Metrics has 2xx distribution count');
        $this->assert(isset($metrics['status_distribution']['4xx']), 'Metrics has 4xx distribution count');
        $this->assert(isset($metrics['status_distribution']['5xx']), 'Metrics has 5xx distribution count');
        $this->assert(isset($metrics['storage']['formatted']), 'Metrics has formatted storage string');
    }

    private function testUserListAndFilters(User $admin, User $regularUser): void
    {
        $data = $this->adminService->getUsers([], 1, 10);

        $this->assert($data['total'] >= 2, 'AdminService::getUsers returns total count of users');
        $this->assert(is_array($data['items']) && count($data['items']) > 0, 'AdminService::getUsers returns list items');

        $firstUser = $data['items'][0];
        $this->assert(isset($firstUser['outbound_count']), 'User item includes aggregate outbound_count');
        $this->assert(isset($firstUser['catcher_count']), 'User item includes aggregate catcher_count');
        $this->assert(!isset($firstUser['password_hash']), 'User item does NOT expose password_hash');

        // Test filter by status
        $activeOnly = $this->adminService->getUsers(['status' => 'active']);
        foreach ($activeOnly['items'] as $u) {
            $this->assert($u['status'] === 'active', 'Status filter returns only active users');
        }

        // Test keyword filter
        $search = $this->adminService->getUsers(['keyword' => $regularUser->email]);
        $this->assert($search['total'] >= 1, 'Keyword filter successfully matches email');
    }

    private function testUserDetailAndAggregateUsage(User $regularUser): void
    {
        $detail = $this->adminService->getUserDetail($regularUser->id);

        $this->assert(isset($detail['user']), 'User detail contains user object');
        $this->assert($detail['user']['id'] === $regularUser->id, 'User detail matches target user id');
        $this->assert(isset($detail['aggregate_usage']['outbound_requests']), 'User detail contains outbound_requests aggregate');
        $this->assert(isset($detail['aggregate_usage']['catchers']), 'User detail contains catchers aggregate');
        $this->assert(isset($detail['aggregate_usage']['collections']), 'User detail contains collections aggregate');
    }

    private function testUserStatusToggleAndSelfLockoutPrevention(User $admin, User $regularUser): void
    {
        // 1. Admin attempts to suspend themselves
        $selfLockoutPrevented = false;
        try {
            $this->adminService->setUserStatus($admin->id, $admin->id, 'suspended');
        } catch (Throwable $e) {
            $selfLockoutPrevented = true;
        }
        $this->assert($selfLockoutPrevented, 'Super Admin cannot suspend or change status of their own account');

        // 2. Suspend regular user
        $suspended = $this->adminService->setUserStatus($admin->id, $regularUser->id, 'suspended');
        $this->assert($suspended, 'setUserStatus successfully suspends regular user');

        $reloaded = User::findById($regularUser->id);
        $this->assert($reloaded->status === 'suspended', 'Target user status in DB updated to suspended');

        // 3. Reactivate regular user
        $reactivated = $this->adminService->setUserStatus($admin->id, $regularUser->id, 'active');
        $this->assert($reactivated, 'setUserStatus successfully reactivates regular user');

        $reloaded = User::findById($regularUser->id);
        $this->assert($reloaded->status === 'active', 'Target user status in DB restored to active');
    }

    private function testAuditLogging(User $admin, User $regularUser): void
    {
        // Perform action that creates audit log
        $this->adminService->setUserStatus($admin->id, $regularUser->id, 'suspended');
        $this->adminService->setUserStatus($admin->id, $regularUser->id, 'active');

        $logsData = $this->adminService->getAuditLogs(1, 10);
        $this->assert($logsData['total'] >= 2, 'Audit logs contains recorded admin actions');

        $firstLog = $logsData['items'][0];
        $this->assert($firstLog['admin_user_id'] === $admin->id, 'Audit log correctly identifies admin actor ID');
        $this->assert(in_array($firstLog['action'], ['user_suspended', 'user_reactivated'], true), 'Audit log records valid privileged action name');
        $this->assert(!empty($firstLog['admin_email']), 'Audit log joins admin email');
    }

    private function testZeroPayloadPrivacyGuarantee(User $regularUser): void
    {
        // Insert private mock outbound request
        $pdo = Database::getConnection();
        $pdo->prepare(
            "INSERT INTO `request_history` (`user_id`, `method`, `target_host`, `request_url_redacted`, `request_headers_redacted`, `request_body_redacted`, `response_status`, `response_body`, `created_at`)
             VALUES (?, 'POST', 'api.example.com', 'https://api.example.com/sensitive', '{\"Authorization\":\"Bearer secret_key\"}', '{\"private_ssn\":\"123-45-6789\"}', 200, '{\"card_number\":\"411122223333\"}', NOW())"
        )->execute([$regularUser->id]);

        // 1. Verify AdminService::getUsers() exposes request types (methods) & counts without payload leakage
        $users = $this->adminService->getUsers(['keyword' => $regularUser->email]);
        $first = $users['items'][0] ?? [];
        $this->assert(isset($first['method_breakdown']['POST']) && $first['method_breakdown']['POST'] >= 1, 'AdminService::getUsers includes per-user HTTP method breakdown');
        $jsonOutput = json_encode($users);
        $this->assert(!str_contains($jsonOutput, 'private_ssn'), 'Admin user list does NOT contain private request payload');
        $this->assert(!str_contains($jsonOutput, 'card_number'), 'Admin user list does NOT contain response payload');
        $this->assert(!str_contains($jsonOutput, 'secret_key'), 'Admin user list does NOT contain authorization secrets');

        // 2. Verify AdminService::getUserDetail() exposes method breakdown without payload headers
        $detail = $this->adminService->getUserDetail($regularUser->id);
        $this->assert(isset($detail['request_types']['outbound']['POST']) && $detail['request_types']['outbound']['POST'] >= 1, 'AdminService::getUserDetail includes outbound request method breakdown');
        $detailJson = json_encode($detail);
        $this->assert(!str_contains($detailJson, 'private_ssn'), 'Admin user detail does NOT contain private request payload');
        $this->assert(!str_contains($detailJson, 'card_number'), 'Admin user detail does NOT contain response payload');
        $this->assert(!str_contains($detailJson, 'secret_key'), 'Admin user detail does NOT contain authorization secrets');

        // 3. Verify AdminAuditLog does not store secrets
        $auditLogs = $this->adminService->getAuditLogs();
        $auditJson = json_encode($auditLogs);
        $this->assert(!str_contains($auditJson, 'private_ssn'), 'Audit logs do NOT contain payload secrets');
        $this->assert(!str_contains($auditJson, 'secret_key'), 'Audit logs do NOT contain auth secrets');
    }

    private function testAdminControllerViews(User $admin): void
    {
        $controller = new AdminController($this->adminService);
        $_SESSION['user_id'] = $admin->id;
        $_SESSION['user_role'] = 'super_admin';
        $_SESSION['user'] = $admin->toSafeArray();
        $_SESSION['_csrf_token'] = 'test_token';

        // Overview view
        $req = new Request([], [], [], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin']);
        $req->setUser($admin);
        $resp = $controller->showOverview($req);
        $this->assert($resp->getStatusCode() === 200, 'AdminController::showOverview returns 200 OK');
        $this->assert(str_contains($resp->getBody(), 'Super Admin Portal'), 'showOverview renders portal title');
        $this->assert(str_contains($resp->getBody(), 'Request Types Breakdown'), 'showOverview renders request types breakdown');
        $this->assert(!str_contains($resp->getBody(), '/requests/new'), 'Super Admin navbar does NOT include user workspace /requests/new link');
        $this->assert(!str_contains($resp->getBody(), '/catchers'), 'Super Admin navbar does NOT include user workspace /catchers link');

        // Users view
        $req = new Request([], [], [], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/users']);
        $req->setUser($admin);
        $resp = $controller->showUsers($req);
        $this->assert($resp->getStatusCode() === 200, 'AdminController::showUsers returns 200 OK');
        $this->assert(str_contains($resp->getBody(), 'User Management'), 'showUsers renders user management title');
        $this->assert(str_contains($resp->getBody(), 'Request Types'), 'showUsers renders Request Types column');

        // User detail view
        $req = new Request();
        $req->setRouteParams(['id' => (string) $admin->id]);
        $req->setUser($admin);
        $resp = $controller->showUserDetail($req);
        $this->assert($resp->getStatusCode() === 200, 'AdminController::showUserDetail returns 200 OK');
        $this->assert(str_contains($resp->getBody(), 'Zero-Payload Architectural Protection'), 'showUserDetail renders privacy guarantee banner');
        $this->assert(str_contains($resp->getBody(), 'Change User Password'), 'showUserDetail renders admin password change form');
        $this->assert(str_contains($resp->getBody(), 'Which Type of Requests Sent'), 'showUserDetail renders request types breakdown');

        // Audit logs view
        $req = new Request([], [], [], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/audit-logs']);
        $req->setUser($admin);
        $resp = $controller->showAuditLogs($req);
        $this->assert($resp->getStatusCode() === 200, 'AdminController::showAuditLogs returns 200 OK');
        $this->assert(str_contains($resp->getBody(), 'Security Audit Logs'), 'showAuditLogs renders audit logs title');

        // Admin profile hides Danger Zone / Delete Account and blocks deletion endpoint
        $settingsController = new SettingsController();
        $_SESSION['user'] = $admin->toSafeArray();
        $_SESSION['user_role'] = 'super_admin';
        $profileReq = new Request();
        $profileReq->setUser($admin);
        $profileResp = $settingsController->showProfile($profileReq);
        $this->assert(!str_contains($profileResp->getBody(), 'Permanently Delete Account'), 'Admin settings profile hides Permanently Delete Account option');

        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $delReq = new Request();
        $delReq->setUser($admin);
        $delResp = $settingsController->deleteAccount($delReq);
        unset($_SERVER['CONTENT_TYPE']);
        $this->assert($delResp->getStatusCode() === 403, 'SettingsController::deleteAccount blocks Super Admin deletion with 403');
        $this->assert(User::findById($admin->id) !== null, 'Super Admin account remains untouched in database');
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] {$message}\n";
        } else {
            $this->failed++;
            echo "  [FAIL] {$message}\n";
        }
    }
}

(new SuperAdminTest())->run();
