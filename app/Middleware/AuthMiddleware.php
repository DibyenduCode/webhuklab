<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Models\SystemSetting;
use App\Models\User;

final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            if ($request->isJson() || $request->isAjax()) {
                return (new Response())->error('Unauthenticated.', 'UNAUTHENTICATED', 401);
            }
            $appUrl = Config::get('app.url', '');
            return (new Response())->redirect($appUrl . '/login');
        }

        // Verify user still exists and is active
        $user = User::findById((int) $userId);
        if ($user === null || $user->status !== 'active') {
            $_SESSION = [];
            if ($request->isJson() || $request->isAjax()) {
                return (new Response())->error('Account inactive or not found.', 'UNAUTHENTICATED', 401);
            }
            $appUrl = Config::get('app.url', '');
            return (new Response())->redirect($appUrl . '/login');
        }

        // Enforce email verification OTP when enabled by Super Admin
        if (
            $user->role !== 'super_admin'
            && $user->email_verified_at === null
            && SystemSetting::isEmailVerificationRequired()
        ) {
            $path = $request->getPath();
            $allowedPaths = ['/verify-email', '/verify-email/resend', '/logout', '/api/auth/logout'];

            if (!in_array($path, $allowedPaths, true)) {
                if ($request->isJson() || $request->isAjax() || str_starts_with($path, '/api/')) {
                    return (new Response())->error('Please verify your email address via OTP before continuing.', 'EMAIL_NOT_VERIFIED', 403);
                }
                $appUrl = Config::get('app.url', '');
                return (new Response())->redirect($appUrl . '/verify-email?email=' . urlencode($user->email));
            }
        }

        $request->setUser($user);

        return $next($request);
    }
}
