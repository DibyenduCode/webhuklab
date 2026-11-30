<?php

declare(strict_types=1);

namespace App\Core;

final class Logger
{
    private static string $logPath;

    public static function init(string $storagePath): void
    {
        self::$logPath = rtrim($storagePath, '/\\') . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
        if (!is_dir(self::$logPath)) {
            mkdir(self::$logPath, 0755, true);
        }
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('ERROR', $message, $context);
    }

    public static function security(string $message, array $context = []): void
    {
        self::log('SECURITY', $message, $context);
    }

    private static function log(string $level, string $message, array $context): void
    {
        if (!isset(self::$logPath)) {
            self::$logPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
            if (!is_dir(self::$logPath)) {
                @mkdir(self::$logPath, 0755, true);
            }
        }

        $sanitizedContext = self::sanitize($context);
        $contextStr = empty($sanitizedContext) ? '' : ' ' . json_encode($sanitizedContext, JSON_UNESCAPED_SLASHES);
        $timestamp = gmdate('Y-m-d H:i:s') . ' UTC';
        $logLine = sprintf("[%s] [%s] %s%s\n", $timestamp, $level, $message, $contextStr);

        $file = self::$logPath . 'app-' . gmdate('Y-m-d') . '.log';
        file_put_contents($file, $logLine, FILE_APPEND | LOCK_EX);
    }

    private static function sanitize(array $data): array
    {
        $sensitiveKeys = [
            'password', 'password_confirmation', 'token', 'secret', 'auth',
            'authorization', 'cookie', 'set-cookie', 'api_key', 'apikey', 'app_key'
        ];

        $cleaned = [];
        foreach ($data as $key => $val) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, $sensitiveKeys, true)) {
                $cleaned[$key] = '[REDACTED]';
            } elseif (is_array($val)) {
                $cleaned[$key] = self::sanitize($val);
            } else {
                $cleaned[$key] = $val;
            }
        }

        return $cleaned;
    }
}
