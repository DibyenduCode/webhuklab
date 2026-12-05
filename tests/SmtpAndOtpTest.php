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

use App\Controllers\AuthController;
use App\Core\Database;
use App\Core\Request;
use App\Core\View;
use App\Models\EmailOtp;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\CryptoService;
use App\Services\MailerService;
use Throwable;

final class SmtpAndOtpTest
{
    private int $passed = 0;
    private int $failed = 0;
    private array $originalSmtpSnapshot = [];

    public function run(): void
    {
        echo "=== Running SMTP Setup, Welcome Mail & OTP Tests ===\n";

        $this->snapshotSmtpSettings();
        $this->cleanUpUsers();

        try {
            $this->testCryptoService();
            $this->testSystemSettingAndAdminSmtpValidation();
            $this->testAdminSmtpViewRendering();
            $this->testEmailOtpLifecycleAndLockout();
            $this->testWelcomeOtpAndPasswordResetMailDispatch();
            $this->testControllerOtpValidationAndVerification();
        } finally {
            $this->restoreSmtpSettings();
            $this->cleanUpUsers();
        }

        echo "\nSMTP & OTP Tests Completed: {$this->passed} Passed, {$this->failed} Failed.\n";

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

    private function snapshotSmtpSettings(): void
    {
        $this->originalSmtpSnapshot = SystemSetting::getSmtpConfig();
    }

    private function restoreSmtpSettings(): void
    {
        $pdo = Database::getConnection();
        $pdo->exec("DELETE FROM `system_settings` WHERE `setting_key` LIKE 'smtp_%'");

        if (!empty($this->originalSmtpSnapshot['host']) || !empty($this->originalSmtpSnapshot['enabled'])) {
            SystemSetting::saveSmtpConfig($this->originalSmtpSnapshot, null);
        }
    }

    private function cleanUpUsers(): void
    {
        foreach (['smtp_admin_test@example.com', 'smtp_user_test@example.com'] as $email) {
            $u = User::findByEmail($email);
            if ($u) {
                User::deleteAccount($u->id);
            }
        }
        $pdo = Database::getConnection();
        $pdo->exec("DELETE FROM `email_otps` WHERE `email` LIKE 'smtp_%@example.com'");
    }

    private function testCryptoService(): void
    {
        $secret = 'SuperSecretSmtpAppPassword!@#';
        $encrypted = CryptoService::encrypt($secret);

        $this->assert(str_starts_with($encrypted, 'v1:'), 'Encrypted secret uses versioned AES-256-GCM prefix');
        $this->assert(!str_contains($encrypted, $secret), 'Encrypted payload never leaks plaintext');
        $this->assert(CryptoService::decrypt($encrypted) === $secret, 'Decrypts back to exact original secret');

        $tampered = substr($encrypted, 0, -4) . 'AAAA';
        try {
            CryptoService::decrypt($tampered);
            $this->assert(false, 'Tampered ciphertext should fail authentication tag check');
        } catch (Throwable $e) {
            $this->assert(true, 'Tampered ciphertext rejected by GCM auth tag');
        }
    }

    private function testSystemSettingAndAdminSmtpValidation(): void
    {
        $admin = User::create([
            'name' => 'SMTP Admin',
            'email' => 'smtp_admin_test@example.com',
            'password_hash' => password_hash('AdminPass123!', PASSWORD_DEFAULT),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $adminService = new AdminService();

        // Reject missing host when enabled
        try {
            $adminService->updateSmtpSettings($admin->id, [
                'enabled' => true,
                'host' => '',
                'port' => 587,
                'encryption' => 'tls',
                'from_email' => 'noreply@webhooklab.test',
            ]);
            $this->assert(false, 'Should reject enabled SMTP with empty host');
        } catch (Throwable $e) {
            $this->assert(true, 'Rejects enabled SMTP without host');
        }

        // Save valid SMTP config
        $safe = $adminService->updateSmtpSettings($admin->id, [
            'enabled' => true,
            'host' => 'smtp.example.org',
            'port' => 587,
            'encryption' => 'tls',
            'username' => 'mailer@webhooklab.test',
            'password' => 'SmtpPass98765',
            'from_email' => 'noreply@webhooklab.test',
            'from_name' => 'WebhookLab Mail',
            'send_welcome' => true,
            'require_verification' => false,
        ]);

        $this->assert($safe['enabled'] === true, 'SMTP enabled flag saved');
        $this->assert($safe['has_password'] === true, 'Safe SMTP config marks has_password=true');
        $this->assert(!array_key_exists('password', $safe), 'Safe SMTP config never exposes raw password');

        // Verify password stored encrypted in DB
        $pdo = Database::getConnection();
        $rawRow = $pdo->query("SELECT `setting_value`, `is_encrypted` FROM `system_settings` WHERE `setting_key` = 'smtp_password'")->fetch();
        $this->assert((int) $rawRow['is_encrypted'] === 1, 'SMTP password is flagged encrypted in DB');
        $this->assert($rawRow['setting_value'] !== 'SmtpPass98765', 'SMTP password is not stored in plaintext in DB');

        // Re-save without typing password -> preserves existing password
        $adminService->updateSmtpSettings($admin->id, [
            'enabled' => true,
            'host' => 'smtp.example.org',
            'port' => 465,
            'encryption' => 'ssl',
            'username' => 'mailer@webhooklab.test',
            'password' => '',
            'from_email' => 'noreply@webhooklab.test',
            'from_name' => 'WebhookLab Mail',
            'send_welcome' => true,
        ]);

        $full = SystemSetting::getSmtpConfig();
        $this->assert($full['port'] === 465 && $full['encryption'] === 'ssl', 'Updated port and encryption saved');
        $this->assert($full['password'] === 'SmtpPass98765', 'Blank password field preserves existing encrypted password');
    }

    private function testAdminSmtpViewRendering(): void
    {
        $_SESSION['user'] = [
            'id' => 1,
            'name' => 'Super Admin',
            'email' => 'admin@webhooklab.local',
            'role' => 'super_admin',
        ];
        $_SESSION['_csrf_token'] = 'test_csrf';

        $html = View::render('admin/smtp', [
            'pageTitle' => 'SMTP & Email Setup',
            'adminEmail' => 'admin@webhooklab.local',
            'smtp' => SystemSetting::getSafeSmtpConfig(),
            'errors' => [],
            'successMsg' => null,
            'errorMsg' => null,
        ]);

        $this->assert(str_contains($html, 'SMTP &amp; Email Configuration'), 'Admin SMTP view renders heading');
        $this->assert(str_contains($html, 'Send Test Email'), 'Admin SMTP view renders live test email action');
        $this->assert(str_contains($html, 'Welcome Mail + Verify OTP'), 'Admin SMTP view documents Welcome & OTP workflow');
    }

    private function testEmailOtpLifecycleAndLockout(): void
    {
        $email = 'smtp_otp_only@example.com';
        $otp = EmailOtp::createOtp(null, $email, EmailOtp::PURPOSE_EMAIL_VERIFICATION, 600);

        $this->assert(preg_match('/^\d{6}$/', $otp) === 1, 'OTP is a 6-digit numeric string');

        // Wrong purpose must fail
        $wrongPurpose = EmailOtp::verifyAndConsume($email, EmailOtp::PURPOSE_PASSWORD_RESET, $otp);
        $this->assert($wrongPurpose === null, 'OTP cannot be used for a different purpose');

        // Valid verification consumes OTP
        $ok = EmailOtp::verifyAndConsume($email, EmailOtp::PURPOSE_EMAIL_VERIFICATION, $otp);
        $this->assert($ok !== null, 'Valid OTP verifies and consumes successfully');

        // Replay must fail
        $replay = EmailOtp::verifyAndConsume($email, EmailOtp::PURPOSE_EMAIL_VERIFICATION, $otp);
        $this->assert($replay === null, 'Consumed OTP cannot be replayed');

        // Brute-force lockout after 5 invalid attempts
        $otp2 = EmailOtp::createOtp(null, $email, EmailOtp::PURPOSE_LOGIN_OTP, 600);
        for ($i = 0; $i < 5; $i++) {
            EmailOtp::verifyAndConsume($email, EmailOtp::PURPOSE_LOGIN_OTP, '000000', 5);
        }
        $afterLockout = EmailOtp::verifyAndConsume($email, EmailOtp::PURPOSE_LOGIN_OTP, $otp2, 5);
        $this->assert($afterLockout === null, 'OTP locks out after 5 consecutive failed attempts');
    }

    private function testWelcomeOtpAndPasswordResetMailDispatch(): void
    {
        $sentMessages = [];

        $mockMailer = new MailerService(function (
            array $config,
            string $toEmail,
            string $toName,
            string $subject,
            string $htmlBody,
            string $textBody
        ) use (&$sentMessages): void {
            $sentMessages[] = [
                'from_email' => $config['from_email'],
                'to_email' => $toEmail,
                'subject' => $subject,
                'html' => $htmlBody,
                'text' => $textBody,
            ];
        });

        $auth = new AuthService($mockMailer);

        // 1. Register user -> Welcome email with 6-digit verification OTP
        $user = $auth->register('SMTP User', 'smtp_user_test@example.com', 'InitialPass123!');
        $this->assert(count($sentMessages) === 1, 'Welcome email dispatched immediately on user registration');
        $this->assert($sentMessages[0]['from_email'] === 'noreply@webhooklab.test', 'Welcome email uses configured Super Admin From Email');
        $this->assert(str_contains($sentMessages[0]['subject'], 'Welcome'), 'Welcome email subject contains Welcome');

        preg_match('/Code:\s*(\d{6})/', $sentMessages[0]['text'], $m);
        $welcomeOtp = $m[1] ?? '';
        $this->assert(strlen($welcomeOtp) === 6, 'Welcome email includes 6-digit verification OTP');

        // Verify email with that OTP
        $verifiedUser = $auth->verifyEmailOtp('smtp_user_test@example.com', $welcomeOtp);
        $this->assert($verifiedUser->email_verified_at !== null, 'Email verification OTP marks user email_verified_at');

        // 2. Login OTP flow
        $loginOtp = $auth->sendLoginOtp('smtp_user_test@example.com');
        $this->assert(count($sentMessages) === 2, 'Login OTP email dispatched via configured SMTP');
        $this->assert(str_contains($sentMessages[1]['text'], (string) $loginOtp), 'Login OTP email body contains issued 6-digit OTP');

        $loggedInUser = $auth->loginWithOtp('smtp_user_test@example.com', (string) $loginOtp);
        $this->assert($loggedInUser->id === $user->id, 'User signs in cleanly with Email OTP');

        // 3. Forgot Password -> sends email with BOTH Reset Link AND 6-digit OTP
        $resetToken = $auth->forgotPassword('smtp_user_test@example.com');
        $this->assert($resetToken !== null && count($sentMessages) === 3, 'Password reset email dispatched via configured SMTP');
        $this->assert($sentMessages[2]['from_email'] === 'noreply@webhooklab.test', 'Password reset email uses configured From Email');
        $this->assert(str_contains($sentMessages[2]['text'], $resetToken), 'Password reset email includes reset token URL');

        preg_match('/OTP Code.*?:\s*(\d{6})/', $sentMessages[2]['text'], $rm);
        $resetOtp = $rm[1] ?? '';
        $this->assert(strlen($resetOtp) === 6, 'Password reset email includes 6-digit reset OTP');

        // Reset password using the 6-digit OTP
        $resetOk = $auth->resetPasswordWithOtp('smtp_user_test@example.com', $resetOtp, 'UpdatedPass456!');
        $this->assert($resetOk === true, 'Password reset succeeds using 6-digit OTP');

        $freshLogin = $auth->login('smtp_user_test@example.com', 'UpdatedPass456!');
        $this->assert($freshLogin->id === $user->id, 'New password works after OTP reset');
    }

    private function testControllerOtpValidationAndVerification(): void
    {
        $email = 'smtp_ctrl_otp@example.com';
        $existing = User::findByEmail($email);
        if ($existing) {
            User::deleteAccount($existing->id);
        }

        $pdo = Database::getConnection();
        $pdo->prepare("DELETE FROM `email_otps` WHERE `email` = :email")->execute(['email' => $email]);

        $user = User::create([
            'name' => 'Controller OTP User',
            'email' => $email,
            'password_hash' => password_hash('CtrlPass123!', PASSWORD_DEFAULT),
            'role' => 'user',
            'status' => 'active',
        ]);

        try {
            $controller = new AuthController();
            $origServer = $_SERVER;
            $origPost = $_POST;

            // 1. Verify Email endpoint with real Request validation ('otp' => 'required|min:6|max:10')
            $verifyOtp = EmailOtp::createOtp($user->id, $email, EmailOtp::PURPOSE_EMAIL_VERIFICATION, 600);
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['REQUEST_URI'] = '/verify-email';
            $_POST = ['email' => $email, 'otp' => $verifyOtp];
            $_SESSION = [];

            $resVerify = $controller->verifyEmail(new Request());
            $reloadedAfterVerify = User::findById($user->id);
            $this->assert($resVerify->getStatusCode() === 302, 'AuthController::verifyEmail redirects cleanly with valid 6-digit numeric OTP');
            $this->assert(empty($_SESSION['_flash_errors']), 'AuthController::verifyEmail sets no OTP validation error banner');
            $this->assert($reloadedAfterVerify !== null && $reloadedAfterVerify->email_verified_at !== null, 'AuthController::verifyEmail persists email_verified_at in database');

            // 2. Login OTP endpoint
            $loginOtp = EmailOtp::createOtp($user->id, $email, EmailOtp::PURPOSE_LOGIN_OTP, 600);
            $_SERVER['REQUEST_URI'] = '/login/otp/verify';
            $_POST = ['email' => $email, 'otp' => $loginOtp];
            $_SESSION = [];

            $resLogin = $controller->verifyLoginOtp(new Request());
            $this->assert($resLogin->getStatusCode() === 302, 'AuthController::verifyLoginOtp redirects after verifying 6-digit OTP');
            $this->assert((int) ($_SESSION['user_id'] ?? 0) === $user->id, 'AuthController::verifyLoginOtp logs user into session');

            // 3. Reset Password OTP endpoint
            $resetOtp = EmailOtp::createOtp($user->id, $email, EmailOtp::PURPOSE_PASSWORD_RESET, 600);
            $_SERVER['REQUEST_URI'] = '/reset-password';
            $_POST = [
                'email' => $email,
                'otp' => $resetOtp,
                'password' => 'ResetCtrlPass789!',
                'password_confirmation' => 'ResetCtrlPass789!',
            ];
            $_SESSION = [];

            $resReset = $controller->resetPassword(new Request());
            $this->assert($resReset->getStatusCode() === 302, 'AuthController::resetPassword redirects after verifying 6-digit OTP');
            $this->assert(empty($_SESSION['_flash_errors']), 'AuthController::resetPassword produces no OTP validation error');
            $reloadedAfterReset = User::findById($user->id);
            $this->assert($reloadedAfterReset !== null && password_verify('ResetCtrlPass789!', $reloadedAfterReset->password_hash), 'AuthController::resetPassword updates password hash cleanly');
        } finally {
            $_SERVER = $origServer ?? [];
            $_POST = $origPost ?? [];
            $pdo->prepare("DELETE FROM `email_otps` WHERE `email` = :email")->execute(['email' => $email]);
            User::deleteAccount($user->id);
        }
    }
}

$test = new SmtpAndOtpTest();
$test->run();
