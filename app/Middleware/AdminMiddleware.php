<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

final class AdminMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $role = $_SESSION['user_role'] ?? null;

        if ($role !== 'super_admin') {
            if ($request->isJson() || $request->isAjax()) {
                return (new Response())->error('Unauthorized. Super Admin access required.', 'FORBIDDEN', 403);
            }
            return (new Response())->html('<h1>403 - Forbidden</h1><p>Super Admin privileges are required to access this resource.</p>', 403);
        }

        return $next($request);
    }
}
