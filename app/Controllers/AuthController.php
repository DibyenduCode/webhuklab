<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuthService;
use App\Services\MailerService;
use Throwable;

final class AuthController extends Controller
{
    private AuthService $authService;
    private MailerService $mailer;

    public function __construct()
    {
        $this->mailer = new MailerService();
        $this->authService = new AuthService($this->mailer);
    }

    public function showRegister(Request $request): Response
    {
        return $this->view('auth/register', [
            'pageTitle' => 'Create Account',
            'errors' => $_SESSION['_flash_errors'] ?? [],
            'old' => $_SESSION['_old_input'] ?? [],
        ]);
    }

    public function register(Request $request): Response
    {
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|min:8|max:100|confirmed',
        ]);

        try {
            $user = $this->authService->register(
                $validated['name'],
                $validated['email'],
                $validated['password']
            );
            $this->authService->startUserSession($user);

            unset($_SESSION['_flash_errors'], $_SESSION['_old_input']);

            if (SystemSetting::isEmailVerificationRequired() && $user->email_verified_at === null) {
                $_SESSION['_flash_success'] = 'Account created! Please enter the 6-digit OTP sent to your email to verify your account.';
                return $this->redirect(Config::get('app.url') . '/verify-email?email=' . urlencode($user->email));
            }

            if ($this->mailer->isConfigured()) {
                $_SESSION['_flash_success'] = 'Welcome to WebhookLab! A welcome email with your verification OTP has been sent to ' . $user->email . '.';
            }

            return $this->redirect(Config::get('app.url') . '/dashboard');
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['email' => [$e->getMessage()]];
            $_SESSION['_old_input'] = $request->all();
            return $this->redirect(Config::get('app.url') . '/register');
        }
    }

    public function showLogin(Request $request): Response
    {
        $successMsg = $_SESSION['_flash_success'] ?? null;
        unset($_SESSION['_flash_success']);

        return $this->view('auth/login', [
            'pageTitle' => 'Sign In',
            'errors' => $_SESSION['_flash_errors'] ?? [],
            'old' => $_SESSION['_old_input'] ?? [],
            'successMsg' => $successMsg,
            'smtpConfigured' => $this->mailer->isConfigured(),
        ]);
    }

    public function login(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        try {
            $remember = !empty($request->input('remember_me'));
            $user = $this->authService->login($validated['email'], $validated['password'], $remember);
            unset($_SESSION['_flash_errors'], $_SESSION['_old_input']);

            $target = $user->role === 'super_admin' ? '/admin' : '/dashboard';
            return $this->redirect(Config::get('app.url') . $target);
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['auth' => [$e->getMessage()]];
            $_SESSION['_old_input'] = ['email' => $validated['email']];
            return $this->redirect(Config::get('app.url') . '/login');
        }
    }

    public function showLoginOtp(Request $request): Response
    {
        $successMsg = $_SESSION['_flash_success'] ?? null;
        unset($_SESSION['_flash_success']);

        $errors = $_SESSION['_flash_errors'] ?? [];
        unset($_SESSION['_flash_errors']);

        $email = (string) ($request->query('email', '') ?: ($_SESSION['_otp_login_email'] ?? ''));

        return $this->view('auth/login-otp', [
            'pageTitle' => 'Sign In with Email OTP',
            'email' => $email,
            'errors' => $errors,
            'successMsg' => $successMsg,
            'smtpConfigured' => $this->mailer->isConfigured(),
            'devOtp' => $_SESSION['_dev_login_otp'] ?? null,
        ]);
    }

    public function sendLoginOtp(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
        ]);

        $email = strtolower(trim($validated['email']));
        $otp = $this->authService->sendLoginOtp($email);

        $_SESSION['_otp_login_email'] = $email;
        if ($otp && !$this->mailer->isConfigured() && Config::get('app.debug')) {
            $_SESSION['_dev_login_otp'] = $otp;
        } else {
            unset($_SESSION['_dev_login_otp']);
        }

        $_SESSION['_flash_success'] = 'If an active account exists for that email, a 6-digit login OTP has been sent.';
        return $this->redirect(Config::get('app.url') . '/login/otp?email=' . urlencode($email));
    }

    public function verifyLoginOtp(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
            'otp' => 'required|min:6|max:10',
        ]);

        try {
            $remember = !empty($request->input('remember_me'));
            $user = $this->authService->loginWithOtp($validated['email'], $validated['otp'], $remember);
            unset($_SESSION['_flash_errors'], $_SESSION['_otp_login_email'], $_SESSION['_dev_login_otp']);

            $target = $user->role === 'super_admin' ? '/admin' : '/dashboard';
            return $this->redirect(Config::get('app.url') . $target);
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['otp' => [$e->getMessage()]];
            return $this->redirect(Config::get('app.url') . '/login/otp?email=' . urlencode($validated['email']));
        }
    }

    public function showVerifyEmail(Request $request): Response
    {
        $successMsg = $_SESSION['_flash_success'] ?? null;
        unset($_SESSION['_flash_success']);

        $errors = $_SESSION['_flash_errors'] ?? [];
        unset($_SESSION['_flash_errors']);

        $sessionUser = $request->getUser();
        if (!$sessionUser && !empty($_SESSION['user_id'])) {
            $sessionUser = User::findById((int) $_SESSION['user_id']);
        }

        $email = (string) ($request->query('email', '') ?: ($sessionUser ? $sessionUser->email : ''));

        return $this->view('auth/verify-email', [
            'pageTitle' => 'Verify Email Address',
            'email' => $email,
            'errors' => $errors,
            'successMsg' => $successMsg,
            'smtpConfigured' => $this->mailer->isConfigured(),
            'devOtp' => $_SESSION['_dev_verify_otp'] ?? null,
        ]);
    }

    public function verifyEmail(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
            'otp' => 'required|min:6|max:10',
        ]);

        try {
            $this->authService->verifyEmailOtp($validated['email'], $validated['otp']);
            unset($_SESSION['_flash_errors'], $_SESSION['_dev_verify_otp']);

            if (!empty($_SESSION['user_id'])) {
                $_SESSION['_flash_success'] = 'Your email address has been verified successfully!';
                return $this->redirect(Config::get('app.url') . '/dashboard');
            }

            $_SESSION['_flash_success'] = 'Email verified! You may now sign in.';
            return $this->redirect(Config::get('app.url') . '/login');
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['otp' => [$e->getMessage()]];
            return $this->redirect(Config::get('app.url') . '/verify-email?email=' . urlencode($validated['email']));
        }
    }

    public function resendVerificationOtp(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
        ]);

        $email = strtolower(trim($validated['email']));
        $target = User::findByEmail($email);

        if ($target !== null && $target->status === 'active') {
            $otp = $this->authService->sendVerificationOtp($target);
            if ($otp && !$this->mailer->isConfigured() && Config::get('app.debug')) {
                $_SESSION['_dev_verify_otp'] = $otp;
            } else {
                unset($_SESSION['_dev_verify_otp']);
            }
        }

        $_SESSION['_flash_success'] = 'If that account is active, a new 6-digit verification OTP has been dispatched.';
        return $this->redirect(Config::get('app.url') . '/verify-email?email=' . urlencode($email));
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout();
        return $this->redirect(Config::get('app.url') . '/login');
    }

    public function showForgotPassword(Request $request): Response
    {
        $successMsg = $_SESSION['_flash_success'] ?? null;
        unset($_SESSION['_flash_success']);

        return $this->view('auth/forgot-password', [
            'pageTitle' => 'Reset Password',
            'errors' => $_SESSION['_flash_errors'] ?? [],
            'successMsg' => $successMsg,
            'resetToken' => $_SESSION['_dev_reset_token'] ?? null,
            'resetEmail' => $_SESSION['_dev_reset_email'] ?? '',
            'smtpConfigured' => $this->mailer->isConfigured(),
        ]);
    }

    public function forgotPassword(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
        ]);

        $email = strtolower(trim($validated['email']));
        $token = $this->authService->forgotPassword($email);
        $smtpReady = $this->mailer->isConfigured();

        if ($request->isJson() || str_starts_with($request->getPath(), '/api/')) {
            return $this->success(null, 'If an account exists with that email, password reset instructions have been sent.');
        }

        if ($token && !$smtpReady && Config::get('app.debug')) {
            $_SESSION['_dev_reset_token'] = $token;
        } else {
            unset($_SESSION['_dev_reset_token']);
        }

        $_SESSION['_dev_reset_email'] = $email;
        $_SESSION['_flash_success'] = $smtpReady
            ? 'If an account exists with that email, a password reset link and 6-digit OTP have been sent to your inbox.'
            : 'If an account exists with that email, a password reset link has been generated.';

        return $this->redirect(Config::get('app.url') . '/forgot-password');
    }

    public function showResetPassword(Request $request): Response
    {
        $token = (string) $request->query('token', '');
        $email = (string) ($request->query('email', '') ?: ($_SESSION['_dev_reset_email'] ?? ''));
        $errors = $_SESSION['_flash_errors'] ?? [];
        unset($_SESSION['_flash_errors']);

        return $this->view('auth/reset-password', [
            'pageTitle' => 'Set New Password',
            'token' => $token,
            'email' => $email,
            'mode' => $token !== '' ? 'token' : 'otp',
            'errors' => $errors,
        ]);
    }

    public function resetPassword(Request $request): Response
    {
        $token = trim((string) $request->input('token', ''));
        $email = trim((string) $request->input('email', ''));
        $otp = trim((string) $request->input('otp', ''));

        $isApi = $request->isJson() || str_starts_with($request->getPath(), '/api/');

        if ($token !== '') {
            $validated = $this->validate($request, [
                'token' => 'required',
                'password' => 'required|min:8|max:100|confirmed',
            ]);

            try {
                $this->authService->resetPassword($validated['token'], $validated['password']);
                unset($_SESSION['_dev_reset_token'], $_SESSION['_dev_reset_email'], $_SESSION['_flash_errors']);

                if ($isApi) {
                    return $this->success(null, 'Password reset successfully.');
                }

                $_SESSION['_flash_success'] = 'Password reset successfully. You may now log in.';
                return $this->redirect(Config::get('app.url') . '/login');
            } catch (Throwable $e) {
                if ($isApi) {
                    return $this->error($e->getMessage(), 'RESET_FAILED', 422);
                }
                $_SESSION['_flash_errors'] = ['token' => [$e->getMessage()]];
                return $this->redirect(Config::get('app.url') . '/reset-password?token=' . urlencode($validated['token']));
            }
        }

        // OTP-based password reset
        $validated = $this->validate($request, [
            'email' => 'required|email',
            'otp' => 'required|min:6|max:10',
            'password' => 'required|min:8|max:100|confirmed',
        ]);

        try {
            $this->authService->resetPasswordWithOtp($validated['email'], $validated['otp'], $validated['password']);
            unset($_SESSION['_dev_reset_token'], $_SESSION['_dev_reset_email'], $_SESSION['_flash_errors']);

            if ($isApi) {
                return $this->success(null, 'Password reset via OTP successfully.');
            }

            $_SESSION['_flash_success'] = 'Password reset successfully via OTP. You may now log in.';
            return $this->redirect(Config::get('app.url') . '/login');
        } catch (Throwable $e) {
            if ($isApi) {
                return $this->error($e->getMessage(), 'RESET_FAILED', 422);
            }
            $_SESSION['_flash_errors'] = ['otp' => [$e->getMessage()]];
            return $this->redirect(Config::get('app.url') . '/reset-password?email=' . urlencode($email));
        }
    }

    // --- API Endpoints ---

    public function apiRegister(Request $request): Response
    {
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|min:8|max:100',
        ]);

        try {
            $user = $this->authService->register(
                $validated['name'],
                $validated['email'],
                $validated['password']
            );
            $this->authService->startUserSession($user);

            return $this->success($user->toSafeArray(), 'Account created successfully', 201);
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'REGISTRATION_FAILED', 422);
        }
    }

    public function apiLogin(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        try {
            $remember = !empty($request->input('remember_me'));
            $user = $this->authService->login($validated['email'], $validated['password'], $remember);
            return $this->success($user->toSafeArray(), 'Logged in successfully');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'LOGIN_FAILED', 401);
        }
    }

    public function apiLogout(Request $request): Response
    {
        $this->authService->logout();
        return $this->success(null, 'Logged out successfully');
    }

    public function apiMe(Request $request): Response
    {
        $user = $request->getUser();
        return $this->success($user ? $user->toSafeArray() : null, 'Current user profile');
    }

    public function apiUpdateMe(Request $request): Response
    {
        $user = $request->getUser();
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
        ]);

        try {
            $updated = $this->authService->updateProfile($user->id, $validated['name'], $validated['email']);
            return $this->success($updated->toSafeArray(), 'Profile updated successfully');
        } catch (Throwable $e) {
            return $this->error($e->getMessage(), 'UPDATE_FAILED', 422);
        }
    }
}
