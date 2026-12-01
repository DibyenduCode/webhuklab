<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;

/**
 * Prevents Super Admin accounts from entering regular user workspace routes.
 */
final class UserOnlyMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $user = $request->getUser();
        $role = $user ? $user->role : ($_SESSION['user_role'] ?? 'user');

        if ($role === 'super_admin') {
            $path = $request->getPath();
            if ($request->isJson() || $request->isAjax() || str_starts_with($path, '/api/')) {
                return (new Response())->error(
                    'User workspace features are separated for standard user accounts only.',
                    'USER_ROLE_REQUIRED',
                    403
                );
            }

            $appUrl = Config::get('app.url', '');
            return (new Response())->redirect($appUrl . '/admin');
        }

        return $next($request);
    }
}
