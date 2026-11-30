<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $method = $request->getMethod();
        $safeMethods = ['GET', 'HEAD', 'OPTIONS'];

        if (in_array($method, $safeMethods, true)) {
            return $next($request);
        }

        // Get session CSRF token
        $sessionToken = $_SESSION['_csrf_token'] ?? null;
        if (!$sessionToken) {
            return $this->csrfFailed($request);
        }

        // Check header or form body
        $token = $request->getHeader('x-csrf-token') ?? $request->input('_csrf');

        if (!$token || !is_string($token) || !hash_equals($sessionToken, $token)) {
            return $this->csrfFailed($request);
        }

        return $next($request);
    }

    private function csrfFailed(Request $request): Response
    {
        $res = new Response();
        if ($request->isJson() || $request->isAjax()) {
            return $res->error('CSRF token mismatch or expired.', 'CSRF_ERROR', 403);
        }

        return $res->html(
            '<h1>403 - CSRF Token Verification Failed</h1>' .
            '<p>Your session may have expired or the security token was invalid. Please return and try again.</p>',
            403
        );
    }
}
