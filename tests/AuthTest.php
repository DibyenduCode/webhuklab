<?php

declare(strict_types=1);

namespace Tests;

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;
require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Models\PasswordResetToken;
use App\Models\RememberToken;
use App\Models\User;
use App\Services\AuthService;
use Throwable;

final class AuthTest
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
        echo "=== Running Authentication & Security Tests ===\n";

        // Clean up any previous test user
        $this->cleanUp();

        $this->testRegistration();
        $this->testDuplicateEmailRejection();
        $this->testLoginSuccessAndFailure();
        $this->testSuspendedUserBlock();
        $this->testCsrfProtection();
        $this->testGuestMiddleware();
        $this->testAuthMiddleware();
        $this->testAdminMiddleware();
        $this->testPasswordResetFlow();
        $this->testRememberMeTokenFlow();
        $this->testTenantAndDataIsolation();

        echo "\nAuth Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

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

    private function cleanUp(): void
    {
        $testEmails = ['tester@example.com', 'test2@example.com'];
        foreach ($testEmails as $email) {
            $u = User::findByEmail($email);
            if ($u) {
                User::deleteAccount($u->id);
            }
        }
    }

    private function testRegistration(): void
    {
        $user = $this->auth->register('John Tester', 'tester@example.com', 'StrongSecret123!');
        $this->assert($user->id > 0, 'User is created with positive ID');
        $this->assert($user->email === 'tester@example.com', 'User email is properly saved');
        $this->assert($user->role === 'user', 'Default role is user');
        $this->assert(password_verify('StrongSecret123!', $user->password_hash), 'Password is securely hashed');
        $this->assert(!str_contains($user->password_hash, 'StrongSecret123!'), 'Plaintext password is not stored');
    }

    private function testDuplicateEmailRejection(): void
    {
        try {
            $this->auth->register('Duplicate John', 'tester@example.com', 'StrongSecret123!');
            $this->assert(false, 'Should have thrown exception on duplicate email');
        } catch (Throwable $e) {
            $this->assert(true, 'Duplicate registration is rejected: ' . $e->getMessage());
        }
    }

    private function testLoginSuccessAndFailure(): void
    {
        // Successful login
        $user = $this->auth->login('tester@example.com', 'StrongSecret123!');
        $this->assert($user->id > 0, 'Login succeeds with valid credentials');
        $this->assert($_SESSION['user_id'] === $user->id, 'Session contains authenticated user_id');

        // Invalid password
        try {
            $this->auth->login('tester@example.com', 'WrongPassword123!');
            $this->assert(false, 'Login should fail with wrong password');
        } catch (Throwable $e) {
            $this->assert(true, 'Login fails with wrong password');
        }

        // Invalid email
        try {
            $this->auth->login('nonexistent@example.com', 'StrongSecret123!');
            $this->assert(false, 'Login should fail with nonexistent email');
        } catch (Throwable $e) {
            $this->assert(true, 'Login fails with nonexistent email');
        }
    }

    private function testSuspendedUserBlock(): void
    {
        $user = User::findByEmail('tester@example.com');
        User::update($user->id, ['status' => 'suspended']);

        try {
            $this->auth->login('tester@example.com', 'StrongSecret123!');
            $this->assert(false, 'Suspended user should not be allowed to log in');
        } catch (Throwable $e) {
            $this->assert(true, 'Suspended user login is blocked');
        }

        // Restore active status
        User::update($user->id, ['status' => 'active']);
    }

    private function testCsrfProtection(): void
    {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        $csrfMiddleware = new CsrfMiddleware();

        // 1. POST without token should be blocked (403)
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REQUEST_URI'] = '/api/auth/register';
        $_POST = [];
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        $reqWithoutToken = new Request();

        $res = $csrfMiddleware->handle($reqWithoutToken, function () {
            return (new Response())->success();
        });
        $this->assert($res->getStatusCode() === 403, 'CSRF blocks POST request without token');

        // 2. POST with invalid token should be blocked (403)
        $_POST['_csrf'] = 'invalid-token-here';
        $reqWithInvalidToken = new Request();
        $res = $csrfMiddleware->handle($reqWithInvalidToken, function () {
            return (new Response())->success();
        });
        $this->assert($res->getStatusCode() === 403, 'CSRF blocks POST request with invalid token');

        // 3. POST with matching token should pass
        $_POST['_csrf'] = $_SESSION['_csrf_token'];
        $reqWithValidToken = new Request();
        $res = $csrfMiddleware->handle($reqWithValidToken, function () {
            return (new Response())->success(null, 'OK');
        });
        $this->assert($res->getStatusCode() === 200, 'CSRF allows POST request with valid token');
    }

    private function testGuestMiddleware(): void
    {
        $guestMiddleware = new GuestMiddleware();

        // When logged in -> redirect to /dashboard
        $_SESSION['user_id'] = 1;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/login';
        $req = new Request();

        $res = $guestMiddleware->handle($req, function () {
            return (new Response())->html('login form');
        });
        $this->assert($res->getStatusCode() === 302, 'GuestMiddleware redirects logged-in user away from guest page');

        // When logged out -> allows access
        unset($_SESSION['user_id']);
        $res = $guestMiddleware->handle($req, function () {
            return (new Response())->html('login form');
        });
        $this->assert($res->getStatusCode() === 200, 'GuestMiddleware permits unauthenticated user to access login');
    }

    private function testAuthMiddleware(): void
    {
        $authMiddleware = new AuthMiddleware();

        // When logged out -> redirect to /login
        unset($_SESSION['user_id']);
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/dashboard';
        $req = new Request();

        $res = $authMiddleware->handle($req, function () {
            return (new Response())->html('dashboard');
        });
        $this->assert($res->getStatusCode() === 302, 'AuthMiddleware redirects unauthenticated user to /login');

        // When logged in with valid user -> allows access
        $user = User::findByEmail('tester@example.com');
        $_SESSION['user_id'] = $user->id;
        $res = $authMiddleware->handle($req, function () {
            return (new Response())->html('dashboard');
        });
        $this->assert($res->getStatusCode() === 200, 'AuthMiddleware permits active authenticated user');
    }

    private function testAdminMiddleware(): void
    {
        $adminMiddleware = new AdminMiddleware();

        // When user has role 'user' -> 403 Forbidden
        $_SESSION['user_role'] = 'user';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/api/admin/overview';
        $req = new Request();

        $res = $adminMiddleware->handle($req, function () {
            return (new Response())->success(null, 'admin data');
        });
        $this->assert($res->getStatusCode() === 403, 'AdminMiddleware blocks standard user (403 Forbidden)');

        // When user has role 'super_admin' -> 200 OK
        $_SESSION['user_role'] = 'super_admin';
        $res = $adminMiddleware->handle($req, function () {
            return (new Response())->success(null, 'admin data');
        });
        $this->assert($res->getStatusCode() === 200, 'AdminMiddleware permits super_admin');
    }

    private function testPasswordResetFlow(): void
    {
        $user = User::findByEmail('tester@example.com');
        $rawToken = $this->auth->forgotPassword('tester@example.com');
        $this->assert(is_string($rawToken) && strlen($rawToken) === 64, 'Password reset token is high-entropy 64-char hex string');

        // Verify token in DB is stored as SHA-256 hash, not raw token
        $record = PasswordResetToken::verifyToken($rawToken);
        $this->assert($record !== null, 'Reset token is successfully verified');
        $this->assert($record['token_hash'] === hash('sha256', $rawToken), 'Token is stored hashed at rest');

        // Reset password using token
        $result = $this->auth->resetPassword($rawToken, 'BrandNewStrongPassword456!');
        $this->assert($result === true, 'Password reset succeeded');

        // Verify login works with new password
        $updatedUser = $this->auth->login('tester@example.com', 'BrandNewStrongPassword456!');
        $this->assert($updatedUser !== null, 'Login succeeds with new password');

        // Single-use token check: attempting to use the same token again must fail
        try {
            $this->auth->resetPassword($rawToken, 'AnotherPassword789!');
            $this->assert(false, 'Reusing an already consumed password reset token must fail');
        } catch (Throwable $e) {
            $this->assert(true, 'Reusing password reset token is rejected (single-use guarantee)');
        }
    }

    private function testRememberMeTokenFlow(): void
    {
        $user = User::findByEmail('tester@example.com');
        RememberToken::revokeAllForUser($user->id);

        // 1. Issue & verify/rotate token
        $cookieVal = RememberToken::issueToken($user->id);
        $this->assert(str_contains($cookieVal, ':') && strlen($cookieVal) === 89, 'Remember token issued in selector:validator format');

        $rotated = RememberToken::verifyAndRotate($cookieVal);
        $this->assert($rotated !== null && $rotated['user_id'] === $user->id, 'Remember token verifies and rotates validator');
        $this->assert($rotated['cookie_value'] !== $cookieVal, 'Rotated cookie value uses a fresh validator');

        // 2. Old validator replay is rejected and revokes the selector
        $replay = RememberToken::verifyAndRotate($cookieVal);
        $this->assert($replay === null, 'Replaying previous remember validator is rejected');

        $afterTamper = RememberToken::verifyAndRotate($rotated['cookie_value']);
        $this->assert($afterTamper === null, 'Suspicious replay invalidates active selector immediately');

        // 3. Resume session via Remember Me cookie
        $cookieVal2 = RememberToken::issueToken($user->id);
        $_SESSION = [];
        $_COOKIE[RememberToken::COOKIE_NAME] = $cookieVal2;
        $resumed = $this->auth->resumeRememberedSession();
        $this->assert($resumed !== null && $resumed->id === $user->id && ($_SESSION['user_id'] ?? null) === $user->id, 'AuthService resumes session via Remember Me cookie');

        // 4. Logout revokes active remember token
        $this->auth->logout();
        $this->assert(!isset($_COOKIE[RememberToken::COOKIE_NAME]), 'Logout clears Remember Me cookie');
        $revokedCheck = RememberToken::verifyAndRotate($cookieVal2);
        $this->assert($revokedCheck === null, 'Logout revokes active Remember Me token in DB');
    }

    private function testTenantAndDataIsolation(): void
    {
        $user = User::findByEmail('tester@example.com');
        $safeArray = $user->toSafeArray();

        $this->assert(!isset($safeArray['password_hash']), 'Safe user representation never includes password_hash');
        $this->assert(isset($safeArray['id'], $safeArray['email'], $safeArray['role']), 'Safe user representation includes public user attributes');
    }
}

$test = new AuthTest();
$test->run();
