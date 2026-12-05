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

use App\Core\Database;
use App\Core\Request;
use App\Core\View;
use App\Models\User;
use App\Services\AuthService;
use Throwable;

final class UiShellTest
{
    private int $passed = 0;
    private int $failed = 0;
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function run(): void
    {
        echo "=== Running UI Shell & Dashboard Tests ===\n";

        $this->testLayoutRoleRendering();
        $this->testDashboardRenderingAndEmptyState();
        $this->testProfileUpdate();
        $this->testPasswordChange();
        $this->testPasswordEyeToggleAndRememberMeViews();
        $this->testCpanelProductionReadinessFiles();
        $this->testAccountDeletion();

        echo "\nUI Shell Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

        if ($this->failed > 0) {
            exit(1);
        }
    }

    private function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo " [PASS] {$message}\n";
        } else {
            $this->failed++;
            echo " [FAIL] {$message}\n";
        }
    }

    private function testLayoutRoleRendering(): void
    {
        // 1. Regular user should NOT see Super Admin link
        $_SESSION['user'] = ['id' => 99, 'name' => 'Regular User', 'email' => 'reg@example.com', 'role' => 'user'];
        $_SESSION['user_role'] = 'user';
        $_SESSION['user_name'] = 'Regular User';
        $_SESSION['user_email'] = 'reg@example.com';
        $_SESSION['_csrf_token'] = 'test-token';

        $htmlUser = View::render('dashboard/index', [
            'pageTitle' => 'Test Dashboard',
            'user' => (object) $_SESSION['user'],
            'stats' => ['outbound_count' => 0, 'catcher_count' => 0, 'captured_events_count' => 0, 'collections_count' => 0],
            'recentRequests' => [],
            'recentEvents' => [],
        ]);

        $this->assert(!str_contains($htmlUser, 'Super Admin'), 'Standard user does not see Super Admin link in navbar');

        // 2. Super admin SHOULD see Super Admin link
        $_SESSION['user']['role'] = 'super_admin';
        $_SESSION['user_role'] = 'super_admin';

        $htmlAdmin = View::render('dashboard/index', [
            'pageTitle' => 'Test Dashboard',
            'user' => (object) $_SESSION['user'],
            'stats' => ['outbound_count' => 0, 'catcher_count' => 0, 'captured_events_count' => 0, 'collections_count' => 0],
            'recentRequests' => [],
            'recentEvents' => [],
        ]);

        $this->assert(str_contains($htmlAdmin, 'Super Admin'), 'Super admin sees Super Admin navigation link');
    }

    private function testDashboardRenderingAndEmptyState(): void
    {
        $html = View::render('dashboard/index', [
            'pageTitle' => 'Developer Workspace',
            'user' => (object) ['name' => 'Bob Builder', 'email' => 'bob@example.com'],
            'stats' => ['outbound_count' => 0, 'catcher_count' => 0, 'captured_events_count' => 0, 'collections_count' => 0],
            'recentRequests' => [],
            'recentEvents' => [],
        ]);

        $this->assert(str_contains($html, 'Developer Workspace'), 'Dashboard renders title');
        $this->assert(str_contains($html, 'No outbound requests yet'), 'Dashboard renders outbound empty state');
        $this->assert(str_contains($html, 'No captured events yet'), 'Dashboard renders inbound empty state');
        $this->assert(str_contains($html, 'n8n Integration Guide'), 'Dashboard renders n8n guide card');
    }

    private function testProfileUpdate(): void
    {
        $u = User::findByEmail('ui_test@example.com');
        if ($u) {
            User::deleteAccount($u->id);
        }

        $user = $this->auth->register('UI Tester', 'ui_test@example.com', 'InitialPassword123!');
        $this->auth->updateProfile($user->id, 'UI Tester Renamed', 'ui_test_new@example.com');

        $updated = User::findById($user->id);
        $this->assert($updated->name === 'UI Tester Renamed', 'User name updated in database');
        $this->assert($updated->email === 'ui_test_new@example.com', 'User email updated in database');
    }

    private function testPasswordChange(): void
    {
        $user = User::findByEmail('ui_test_new@example.com');

        // Wrong current password fails
        try {
            $this->auth->changePassword($user->id, 'WrongCurrentPassword!', 'NewSecretPassword123!');
            $this->assert(false, 'Should fail with incorrect current password');
        } catch (Throwable $e) {
            $this->assert(true, 'Change password rejects wrong current password');
        }

        // Correct password succeeds
        $result = $this->auth->changePassword($user->id, 'InitialPassword123!', 'NewSecretPassword123!');
        $this->assert($result === true, 'Change password succeeds with correct current password');

        // Verify login works with new password
        $freshUser = User::findById($user->id);
        $this->assert(password_verify('NewSecretPassword123!', $freshUser->password_hash), 'New password hash verified');
    }

    private function testPasswordEyeToggleAndRememberMeViews(): void
    {
        $_SESSION['user'] = ['id' => 1, 'name' => 'Test User', 'email' => 'test@example.com', 'role' => 'user'];
        $_SESSION['_csrf_token'] = 'csrf_test';

        $loginHtml = View::render('auth/login', ['pageTitle' => 'Sign In', 'errors' => [], 'old' => []]);
        $this->assert(str_contains($loginHtml, 'data-password-toggle'), 'Login form includes password visibility eye toggle');
        $this->assert(str_contains($loginHtml, 'name="remember_me"'), 'Login form includes Remember me checkbox');
        $this->assert(str_contains($loginHtml, '/forgot-password'), 'Login form keeps Forgot password link');

        $registerHtml = View::render('auth/register', ['pageTitle' => 'Register', 'errors' => [], 'old' => []]);
        $this->assert(substr_count($registerHtml, 'type="button" data-password-toggle') === 2, 'Register form has eye toggles on both password fields');

        $resetHtml = View::render('auth/reset-password', ['pageTitle' => 'Reset', 'token' => 'abc', 'errors' => []]);
        $this->assert(substr_count($resetHtml, 'type="button" data-password-toggle') === 2, 'Reset password form has eye toggles on both password fields');

        $profileHtml = View::render('settings/profile', [
            'pageTitle' => 'Settings',
            'profileUser' => (object) ['name' => 'User', 'email' => 'u@example.com', 'role' => 'user', 'email_verified_at' => null],
            'errors' => [],
        ]);
        $this->assert(substr_count($profileHtml, 'type="button" data-password-toggle') === 4, 'Settings profile has eye toggles on all 4 password inputs');
    }

    private function testCpanelProductionReadinessFiles(): void
    {
        $base = dirname(__DIR__) . DIRECTORY_SEPARATOR;
        $rootHtaccess = file_get_contents($base . '.htaccess') ?: '';
        $publicHtaccess = file_get_contents($base . 'public/.htaccess') ?: '';

        $this->assert(str_contains($rootHtaccess, 'Options -Indexes'), 'Root .htaccess disables directory listing');
        $this->assert(str_contains($rootHtaccess, '.well-known'), 'Root .htaccess preserves .well-known for cPanel AutoSSL');
        $this->assert(str_contains($rootHtaccess, 'app|config|database|routes|storage|bin|tests'), 'Root .htaccess blocks internal directories');
        $this->assert(str_contains($publicHtaccess, 'HTTP_AUTHORIZATION'), 'Public .htaccess preserves Authorization headers on Apache/cPanel');
        $this->assert(is_file($base . 'bin/cpanel-check.php'), 'cPanel preflight checker script exists');
    }

    private function testAccountDeletion(): void
    {
        $user = User::findByEmail('ui_test_new@example.com');
        $userId = $user->id;

        // Delete user
        $deleted = User::deleteAccount($userId);
        $this->assert($deleted === true, 'Account deleted from database');

        $check = User::findById($userId);
        $this->assert($check === null, 'Deleted user cannot be queried from database');
    }
}

$test = new UiShellTest();
$test->run();
