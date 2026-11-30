<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $configs = [];
    private static string $configPath;

    public static function init(string $configPath): void
    {
        self::$configPath = rtrim($configPath, '/\\') . DIRECTORY_SEPARATOR;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);

        if (!isset(self::$configs[$file])) {
            $path = self::$configPath . $file . '.php';
            if (is_file($path)) {
                self::$configs[$file] = require $path;
            } else {
                return $default;
            }
        }

        $current = self::$configs[$file];
        foreach ($parts as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }
}
