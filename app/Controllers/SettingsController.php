<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;
use App\Services\AuthService;
use Throwable;

final class SettingsController extends Controller
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function showProfile(Request $request): Response
    {
        $user = $request->getUser();
        $errors = $_SESSION['_flash_errors'] ?? [];
        $successMsg = $_SESSION['_flash_success'] ?? null;
        unset($_SESSION['_flash_errors'], $_SESSION['_flash_success']);

        return $this->view('settings/profile', [
            'pageTitle' => 'Account Settings',
            'profileUser' => $user,
            'errors' => $errors,
            'successMsg' => $successMsg,
            'smtpConfigured' => (new \App\Services\MailerService())->isConfigured(),
        ]);
    }

    public function updateProfile(Request $request): Response
    {
        $user = $request->getUser();
        $validated = $this->validate($request, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
        ]);

        try {
            $this->authService->updateProfile($user->id, $validated['name'], $validated['email']);
            unset($_SESSION['_flash_errors']);
            $_SESSION['_flash_success'] = 'Profile updated successfully.';
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['profile' => [$e->getMessage()]];
        }

        return $this->redirect(Config::get('app.url') . '/settings/profile');
    }

    public function changePassword(Request $request): Response
    {
        $user = $request->getUser();
        $validated = $this->validate($request, [
            'current_password' => 'required',
            'password' => 'required|min:8|max:100|confirmed',
        ]);

        try {
            $this->authService->changePassword($user->id, $validated['current_password'], $validated['password']);
            unset($_SESSION['_flash_errors']);
            $_SESSION['_flash_success'] = 'Password changed successfully.';
        } catch (Throwable $e) {
            $_SESSION['_flash_errors'] = ['password' => [$e->getMessage()]];
        }

        return $this->redirect(Config::get('app.url') . '/settings/profile');
    }

    public function deleteAccount(Request $request): Response
    {
        $user = $request->getUser();

        if ($user->role === 'super_admin') {
            Logger::security('Blocked attempt to delete Super Admin account', ['user_id' => $user->id]);
            if ($request->isJson() || $request->isAjax()) {
                return $this->error('Super Admin accounts cannot be deleted.', 'ADMIN_DELETE_FORBIDDEN', 403);
            }
            $_SESSION['_flash_error'] = 'Super Admin accounts cannot be deleted.';
            return $this->redirect(Config::get('app.url') . '/settings/profile');
        }

        $validated = $this->validate($request, [
            'confirm_delete' => 'required',
            'password' => 'required',
        ]);

        if (strtolower(trim($validated['confirm_delete'])) !== 'delete my account') {
            $_SESSION['_flash_errors'] = ['delete' => ['Please type "delete my account" exactly to confirm.']];
            return $this->redirect(Config::get('app.url') . '/settings/profile');
        }

        if (!password_verify($validated['password'], $user->password_hash)) {
            $_SESSION['_flash_errors'] = ['delete' => ['Password incorrect. Account deletion aborted.']];
            return $this->redirect(Config::get('app.url') . '/settings/profile');
        }

        // Delete account and cascade delete all user-owned records (foreign keys have ON DELETE CASCADE)
        User::deleteAccount($user->id);
        $this->authService->logout();

        $_SESSION['_flash_success'] = 'Your account and all associated data have been permanently deleted.';
        return $this->redirect(Config::get('app.url') . '/register');
    }
}
