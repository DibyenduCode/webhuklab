<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class App
{
    private static string $baseDir;
    private static Router $router;

    public static function run(string $baseDir): void
    {
        self::$baseDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;

        // Register Autoloader
        require_once self::$baseDir . 'app/Core/Autoloader.php';
        Autoloader::register(self::$baseDir);

        // Load Environment
        Env::load(self::$baseDir . '.env');

        // Initialize Config & Logger
        Config::init(self::$baseDir . 'config');
        Logger::init(self::$baseDir . 'storage');
        View::init(self::$baseDir . 'app/Views');

        // Configure error handlers
        self::registerErrorHandlers();

        // Start secure session
        self::startSession();

        // Create router and load routes
        self::$router = new Router();
        self::loadRoutes();

        // Handle Request & Dispatch
        $request = new Request();

        try {
            $response = self::$router->dispatch($request);
        } catch (ValidationException $e) {
            $response = new Response();
            if ($request->isJson() || $request->isAjax()) {
                $response->error(
                    'The given data was invalid.',
                    'VALIDATION_ERROR',
                    422,
                    $e->getErrors()
                );
            } else {
                $_SESSION['_flash_errors'] = $e->getErrors();
                $_SESSION['_old_input'] = $request->all();
                $referer = $_SERVER['HTTP_REFERER'] ?? Config::get('app.url', '/');
                $response->redirect($referer);
            }
        } catch (Throwable $e) {
            Logger::error('Unhandled exception occurred', [
                'type' => get_class($e),
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
            ]);

            $isDebug = (bool) Config::get('app.debug', false);
            $response = new Response();

            if ($request->isJson() || $request->isAjax()) {
                $msg = $isDebug ? $e->getMessage() : 'An internal error occurred. Please try again later.';
                $response->error($msg, 'INTERNAL_SERVER_ERROR', 500);
            } else {
                $content = $isDebug
                    ? '<h1>500 Internal Error</h1><p>' . htmlspecialchars($e->getMessage()) . '</p><pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>'
                    : '<h1>500 - Internal Server Error</h1><p>Something went wrong on our end. Please try again later.</p>';
                $response->html($content, 500);
            }
        }

        $response->send();
    }

    private static function registerErrorHandlers(): void
    {
        $isDebug = (bool) Config::get('app.debug', false);
        @ini_set('display_errors', $isDebug ? '1' : '0');
        @ini_set('display_startup_errors', $isDebug ? '1' : '0');
        error_reporting(E_ALL);

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
                Logger::warning('PHP deprecation notice', [
                    'message' => $message,
                    'file' => basename($file),
                    'line' => $line,
                ]);
                return true;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
    }

    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionConfig = Config::get('security.session', []);
        $lifetime = (int) ($sessionConfig['lifetime'] ?? 7200);
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
        $secure = !empty($sessionConfig['secure']) || $isHttps;
        $samesite = (string) ($sessionConfig['samesite'] ?? 'Lax');

        session_name((string) ($sessionConfig['name'] ?? 'webhooklab_session'));
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $samesite,
        ]);

        session_start();

        // Resume authenticated session via Remember Me cookie if present
        if (empty($_SESSION['user_id']) && !empty($_COOKIE[\App\Models\RememberToken::COOKIE_NAME])) {
            try {
                (new \App\Services\AuthService())->resumeRememberedSession();
            } catch (Throwable $e) {
                Logger::warning('Failed to resume Remember Me session', ['error' => $e->getMessage()]);
            }
        }

        // Generate CSRF token if missing
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private static function loadRoutes(): void
    {
        $router = self::$router;

        // Load web and API routes
        $webRoutes = self::$baseDir . 'routes/web.php';
        if (is_file($webRoutes)) {
            require $webRoutes;
        }

        $apiRoutes = self::$baseDir . 'routes/api.php';
        if (is_file($apiRoutes)) {
            require $apiRoutes;
        }
    }
}
