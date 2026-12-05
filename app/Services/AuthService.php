<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Models\EmailOtp;
use App\Models\PasswordResetToken;
use App\Models\RememberToken;
use App\Models\SystemSetting;
use App\Models\User;
use RuntimeException;

final class AuthService
{
    private MailerService $mailer;

    public function __construct(?MailerService $mailer = null)
    {
        $this->mailer = $mailer ?? new MailerService();
    }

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

        if ($this->mailer->isConfigured()) {
            $smtpConfig = SystemSetting::getSmtpConfig();
            $otp = EmailOtp::createOtp($user->id, $user->email, EmailOtp::PURPOSE_EMAIL_VERIFICATION, 600);

            if (!empty($smtpConfig['send_welcome'])) {
                $this->mailer->sendWelcomeEmail($user, $otp);
            } elseif (!empty($smtpConfig['require_verification'])) {
                $this->mailer->sendOtpEmail($user->email, $user->name, $otp, EmailOtp::PURPOSE_EMAIL_VERIFICATION);
            }
        }

        return $user;
    }

    public function login(string $email, string $password, bool $remember = false): User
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

        if ($remember) {
            $cookieVal = RememberToken::issueToken($user->id);
            RememberToken::setCookie($cookieVal, time() + RememberToken::TTL_SECONDS);
        }

        Logger::info('User logged in', ['user_id' => $user->id, 'remember' => $remember]);

        return $user;
    }

    public function sendLoginOtp(string $email): ?string
    {
        $normalizedEmail = strtolower(trim($email));
        $user = User::findByEmail($normalizedEmail);

        if ($user === null || $user->status !== 'active') {
            return null;
        }

        $otp = EmailOtp::createOtp($user->id, $user->email, EmailOtp::PURPOSE_LOGIN_OTP, 600);

        if ($this->mailer->isConfigured()) {
            $this->mailer->sendOtpEmail($user->email, $user->name, $otp, EmailOtp::PURPOSE_LOGIN_OTP);
        }

        Logger::info('Login OTP issued', ['user_id' => $user->id]);

        return $otp;
    }

    public function loginWithOtp(string $email, string $otp, bool $remember = false): User
    {
        $normalizedEmail = strtolower(trim($email));
        $consumed = EmailOtp::verifyAndConsume($normalizedEmail, EmailOtp::PURPOSE_LOGIN_OTP, $otp);

        if ($consumed === null) {
            Logger::warning('Invalid or expired login OTP', ['email' => $normalizedEmail]);
            throw new RuntimeException('Invalid or expired 6-digit OTP code.');
        }

        $user = User::findByEmail($normalizedEmail);
        if ($user === null) {
            throw new RuntimeException('Account not found.');
        }

        if ($user->status === 'suspended') {
            Logger::warning('Suspended user tried OTP login', ['user_id' => $user->id]);
            throw new RuntimeException('Your account has been suspended. Please contact support.');
        }

        if ($user->email_verified_at === null) {
            User::markEmailVerified($user->id);
            $user = User::findById($user->id) ?? $user;
        }

        User::updateLastLogin($user->id);
        $this->startUserSession($user);

        if ($remember) {
            $cookieVal = RememberToken::issueToken($user->id);
            RememberToken::setCookie($cookieVal, time() + RememberToken::TTL_SECONDS);
        }

        Logger::info('User logged in via Email OTP', ['user_id' => $user->id, 'remember' => $remember]);

        return $user;
    }

    public function resumeRememberedSession(): ?User
    {
        if (!empty($_SESSION['user_id'])) {
            return null;
        }

        $cookieValue = $_COOKIE[RememberToken::COOKIE_NAME] ?? null;
        if (!is_string($cookieValue) || $cookieValue === '') {
            return null;
        }

        $rotated = RememberToken::verifyAndRotate($cookieValue);
        if ($rotated === null) {
            RememberToken::clearCookie();
            return null;
        }

        $user = User::findById((int) $rotated['user_id']);
        if ($user === null || $user->status !== 'active') {
            RememberToken::revokeByCookieValue($rotated['cookie_value']);
            RememberToken::clearCookie();
            return null;
        }

        $this->startUserSession($user);
        User::updateLastLogin($user->id);
        RememberToken::setCookie($rotated['cookie_value'], (int) $rotated['expires_at_ts']);
        Logger::info('Session resumed via Remember Me cookie', ['user_id' => $user->id]);

        return $user;
    }

    public function sendVerificationOtp(User $user): ?string
    {
        $otp = EmailOtp::createOtp($user->id, $user->email, EmailOtp::PURPOSE_EMAIL_VERIFICATION, 600);

        if ($this->mailer->isConfigured()) {
            $this->mailer->sendOtpEmail($user->email, $user->name, $otp, EmailOtp::PURPOSE_EMAIL_VERIFICATION);
        }

        Logger::info('Email verification OTP issued', ['user_id' => $user->id]);

        return $otp;
    }

    public function verifyEmailOtp(string $email, string $otp): User
    {
        $normalizedEmail = strtolower(trim($email));
        $consumed = EmailOtp::verifyAndConsume($normalizedEmail, EmailOtp::PURPOSE_EMAIL_VERIFICATION, $otp);

        if ($consumed === null) {
            throw new RuntimeException('Invalid or expired verification OTP code.');
        }

        $user = User::findByEmail($normalizedEmail);
        if ($user === null || $user->status !== 'active') {
            throw new RuntimeException('Account not found or inactive.');
        }

        User::markEmailVerified($user->id);
        $updatedUser = User::findById($user->id) ?? $user;

        if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $updatedUser->id) {
            $_SESSION['user'] = $updatedUser->toSafeArray();
        }

        Logger::info('User email verified via OTP', ['user_id' => $updatedUser->id]);

        return $updatedUser;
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
        $rememberCookie = $_COOKIE[RememberToken::COOKIE_NAME] ?? null;
        if (is_string($rememberCookie) && $rememberCookie !== '') {
            RememberToken::revokeByCookieValue($rememberCookie);
        }
        RememberToken::clearCookie();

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
        $otp = EmailOtp::createOtp($user->id, $user->email, EmailOtp::PURPOSE_PASSWORD_RESET, 600);

        if ($this->mailer->isConfigured()) {
            $this->mailer->sendPasswordResetEmail($user, $rawToken, $otp);
        }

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
        RememberToken::revokeAllForUser($userId);

        Logger::info('Password reset completed via link', ['user_id' => $userId]);

        return true;
    }

    public function resetPasswordWithOtp(string $email, string $otp, string $newPassword): bool
    {
        $normalizedEmail = strtolower(trim($email));
        $consumed = EmailOtp::verifyAndConsume($normalizedEmail, EmailOtp::PURPOSE_PASSWORD_RESET, $otp);

        if ($consumed === null) {
            throw new RuntimeException('Invalid or expired 6-digit password reset OTP.');
        }

        $user = User::findByEmail($normalizedEmail);
        if ($user === null || $user->status !== 'active') {
            throw new RuntimeException('Account not found or inactive.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        User::update($user->id, ['password_hash' => $newHash]);
        RememberToken::revokeAllForUser($user->id);

        Logger::info('Password reset completed via OTP', ['user_id' => $user->id]);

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
                $updateData['email_verified_at'] = null;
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
        $updated = User::update($userId, ['password_hash' => $newHash]);
        if ($updated) {
            RememberToken::revokeAllForUser($userId);
        }
        return $updated;
    }
}
