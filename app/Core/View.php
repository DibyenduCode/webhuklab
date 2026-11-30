<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    private static string $viewsPath;

    public static function init(string $viewsPath): void
    {
        self::$viewsPath = rtrim($viewsPath, '/\\') . DIRECTORY_SEPARATOR;
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $viewFile = self::$viewsPath . str_replace('.', DIRECTORY_SEPARATOR, $template) . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException("View template not found: {$template}");
        }

        // Shared view variables
        $data['appName'] = Config::get('app.name', 'WebhookLab');
        $data['appUrl'] = Config::get('app.url', 'http://localhost/WebhookLab');
        $data['user'] = $_SESSION['user'] ?? null;
        $data['csrfToken'] = $_SESSION['_csrf_token'] ?? '';

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === null) {
            return (string) $content;
        }

        $layoutFile = self::$viewsPath . str_replace('.', DIRECTORY_SEPARATOR, $layout) . '.php';
        if (!is_file($layoutFile)) {
            return (string) $content;
        }

        ob_start();
        require $layoutFile;
        return (string) ob_get_clean();
    }

    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
