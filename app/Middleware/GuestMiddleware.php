<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;

final class GuestMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $userId = $_SESSION['user_id'] ?? null;

        if ($userId) {
            if ($request->isJson() || $request->isAjax()) {
                return (new Response())->error('Already authenticated.', 'ALREADY_AUTHENTICATED', 400);
            }
            $appUrl = Config::get('app.url', '');
            return (new Response())->redirect($appUrl . '/dashboard');
        }

        return $next($request);
    }
}
