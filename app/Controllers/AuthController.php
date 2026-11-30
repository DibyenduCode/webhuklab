<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;
use Throwable;

final class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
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
        ]);
    }

    public function login(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        try {
            $this->authService->login($validated['email'], $validated['password']);
            unset($_SESSION['_flash_errors'], $_SESSION['_old_input']);

            return $this->redirect(Config::get('app.url') . '/dashboard');
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['auth' => [$e->getMessage()]];
            $_SESSION['_old_input'] = ['email' => $validated['email']];
            return $this->redirect(Config::get('app.url') . '/login');
        }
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
            'resetToken' => $_SESSION['_dev_reset_token'] ?? null, // Visible in local/dev testing
        ]);
    }

    public function forgotPassword(Request $request): Response
    {
        $validated = $this->validate($request, [
            'email' => 'required|email',
        ]);

        $token = $this->authService->forgotPassword($validated['email']);
        if ($token && Config::get('app.debug')) {
            $_SESSION['_dev_reset_token'] = $token;
        }

        $_SESSION['_flash_success'] = 'If an account exists with that email, a password reset link has been generated.';
        return $this->redirect(Config::get('app.url') . '/forgot-password');
    }

    public function showResetPassword(Request $request): Response
    {
        $token = (string) $request->query('token', '');
        return $this->view('auth/reset-password', [
            'pageTitle' => 'Set New Password',
            'token' => $token,
            'errors' => $_SESSION['_flash_errors'] ?? [],
        ]);
    }

    public function resetPassword(Request $request): Response
    {
        $validated = $this->validate($request, [
            'token' => 'required',
            'password' => 'required|min:8|max:100|confirmed',
        ]);

        try {
            $this->authService->resetPassword($validated['token'], $validated['password']);
            unset($_SESSION['_dev_reset_token'], $_SESSION['_flash_errors']);
            $_SESSION['_flash_success'] = 'Password reset successfully. You may now log in.';
            return $this->redirect(Config::get('app.url') . '/login');
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['token' => [$e->getMessage()]];
            return $this->redirect(Config::get('app.url') . '/reset-password?token=' . urlencode($validated['token']));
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
            $user = $this->authService->login($validated['email'], $validated['password']);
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
