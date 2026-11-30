<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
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

        $request->setUser($user);

        return $next($request);
    }
}
