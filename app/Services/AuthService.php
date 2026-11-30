<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Models\PasswordResetToken;
use App\Models\User;
use RuntimeException;

final class AuthService
{
    public function register(string $name, string $email, string $password): User
    {
        $normalizedEmail = strtolower(trim($email));

        if (User::findByEmail($normalizedEmail) !== null) {
            throw new RuntimeException('An account with this email address already exists.');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $user = User::create([
            'name' => trim($name),
            'email' => $normalizedEmail,
            'password_hash' => $passwordHash,
            'role' => 'user',
            'status' => 'active',
        ]);

        Logger::info('User registered successfully', ['user_id' => $user->id, 'email' => $user->email]);

        return $user;
    }

    public function login(string $email, string $password): User
    {
        $normalizedEmail = strtolower(trim($email));
        $user = User::findByEmail($normalizedEmail);

        if ($user === null || !password_verify($password, $user->password_hash)) {
            Logger::warning('Failed login attempt', ['email' => $normalizedEmail]);
            throw new RuntimeException('Invalid email or password.');
        }

        if ($user->status === 'suspended') {
            Logger::warning('Suspended user tried to login', ['user_id' => $user->id]);
            throw new RuntimeException('Your account has been suspended. Please contact support.');
        }

        // Rehash password if algorithm settings changed
        if (password_needs_rehash($user->password_hash, PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            User::update($user->id, ['password_hash' => $newHash]);
        }

        // Update last login
        User::updateLastLogin($user->id);

        // Regenerate session to prevent session fixation
        $this->startUserSession($user);

        Logger::info('User logged in', ['user_id' => $user->id]);

        return $user;
    }

    public function startUserSession(User $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_role'] = $user->role;
        $_SESSION['user_name'] = $user->name;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user'] = $user->toSafeArray();
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();
        }
    }

    public function forgotPassword(string $email): ?string
    {
        $normalizedEmail = strtolower(trim($email));
        $user = User::findByEmail($normalizedEmail);

        if ($user === null || $user->status !== 'active') {
            // Return null or generic message to prevent account enumeration
            return null;
        }

        $rawToken = PasswordResetToken::createToken($user->id);
        Logger::info('Password reset requested', ['user_id' => $user->id]);

        return $rawToken;
    }

    public function resetPassword(string $rawToken, string $newPassword): bool
    {
        $record = PasswordResetToken::verifyToken($rawToken);
        if ($record === null) {
            throw new RuntimeException('This password reset link is invalid or has expired.');
        }

        $userId = (int) $record['user_id'];
        $user = User::findById($userId);
        if ($user === null || $user->status !== 'active') {
            throw new RuntimeException('Account not found or inactive.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        User::update($userId, ['password_hash' => $newHash]);
        PasswordResetToken::markAsUsed((int) $record['id']);

        Logger::info('Password reset completed', ['user_id' => $userId]);

        return true;
    }

    public function updateProfile(int $userId, string $name, ?string $email = null): User
    {
        $user = User::findById($userId);
        if ($user === null) {
            throw new RuntimeException('User not found.');
        }

        $updateData = ['name' => trim($name)];

        if ($email !== null) {
            $normalizedEmail = strtolower(trim($email));
            if ($normalizedEmail !== $user->email) {
                $existing = User::findByEmail($normalizedEmail);
                if ($existing !== null && $existing->id !== $userId) {
                    throw new RuntimeException('This email is already in use by another account.');
                }
                $updateData['email'] = $normalizedEmail;
            }
        }

        User::update($userId, $updateData);
        $updatedUser = User::findById($userId);

        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] === $userId) {
            $_SESSION['user_name'] = $updatedUser->name;
            $_SESSION['user_email'] = $updatedUser->email;
            $_SESSION['user'] = $updatedUser->toSafeArray();
        }

        return $updatedUser;
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $user = User::findById($userId);
        if ($user === null) {
            throw new RuntimeException('User not found.');
        }

        if (!password_verify($currentPassword, $user->password_hash)) {
            throw new RuntimeException('The current password provided is incorrect.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        return User::update($userId, ['password_hash' => $newHash]);
    }
}
