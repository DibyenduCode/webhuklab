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

    public static function passwordToggleButton(string $label = 'Show password'): string
    {
        $safeLabel = self::escape($label);
        return '<button type="button" data-password-toggle aria-label="' . $safeLabel . '" aria-pressed="false"'
            . ' class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-700 focus:outline-none transition">'
            . '<svg data-eye-open class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">'
            . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>'
            . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>'
            . '</svg>'
            . '<svg data-eye-closed class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">'
            . '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>'
            . '</svg>'
            . '</button>';
    }
}
