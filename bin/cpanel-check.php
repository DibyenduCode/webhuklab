<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;

require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

echo "=== WebhookLab cPanel & Production Readiness Check ===\n\n";

$checks = [];
$hasFailures = false;

$addCheck = static function (string $name, bool $ok, string $detail = '') use (&$checks, &$hasFailures): void {
    $checks[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
    if (!$ok) {
        $hasFailures = true;
    }
};

// 1. PHP Version
$addCheck('PHP Version >= 8.1', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION);

// 2. Required Extensions
foreach (['pdo_mysql', 'curl', 'mbstring', 'openssl', 'json', 'filter'] as $ext) {
    $addCheck("PHP Extension: {$ext}", extension_loaded($ext), extension_loaded($ext) ? 'loaded' : 'MISSING');
}

// 3. .env Presence & Settings
$envPath = $baseDir . '.env';
$addCheck('.env file exists', is_file($envPath), $envPath);

if (is_file($envPath)) {
    \App\Core\Env::load($envPath);
    \App\Core\Config::init($baseDir . 'config');

    $appEnv = (string) \App\Core\Config::get('app.env', 'production');
    $appDebug = (bool) \App\Core\Config::get('app.debug', false);
    $appUrl = (string) \App\Core\Config::get('app.url', '');
    $appKey = (string) \App\Core\Config::get('app.key', '');

    $addCheck('APP_ENV is configured', $appEnv !== '', $appEnv);
    $addCheck('APP_DEBUG disabled in production', $appEnv !== 'production' || !$appDebug, $appDebug ? 'true (WARNING: set false for production)' : 'false');
    $addCheck('APP_URL is valid URL', filter_var($appUrl, FILTER_VALIDATE_URL) !== false, $appUrl);
    $addCheck('APP_KEY is strong (>= 32 chars)', strlen($appKey) >= 32 && !str_contains($appKey, 'replace_with'), strlen($appKey) . ' chars');

    // 4. Storage Permissions
    foreach (['storage/logs', 'storage/cache', 'storage/backups'] as $dir) {
        $fullDir = $baseDir . $dir;
        $writable = is_dir($fullDir) && is_writable($fullDir);
        $addCheck("Directory writable: {$dir}", $writable, $writable ? 'writable' : 'NOT WRITABLE');
    }

    // 5. Database & Migrations Check
    try {
        $pdo = \App\Core\Database::getConnection();
        $addCheck('MySQL database connection', true, 'connected');

        $appliedCount = (int) $pdo->query("SELECT COUNT(*) FROM `migrations`")->fetchColumn();
        $migrationFiles = glob($baseDir . 'database/migrations/*.php') ?: [];
        $pending = count($migrationFiles) - $appliedCount;
        $addCheck('Database migrations up to date', $pending <= 0, "{$appliedCount}/" . count($migrationFiles) . " applied");

        $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'super_admin' AND `status` = 'active'")->fetchColumn();
        $addCheck('Active Super Admin account exists', $adminCount > 0, "{$adminCount} active super_admin");
    } catch (\Throwable $e) {
        $addCheck('MySQL database connection', false, $e->getMessage());
    }
}

foreach ($checks as $c) {
    $badge = $c['ok'] ? '[PASS]' : '[FAIL]';
    echo sprintf("%-6s %-42s %s\n", $badge, $c['name'], $c['detail'] ? "({$c['detail']})" : '');
}

echo "\n";
if ($hasFailures) {
    echo "Result: ACTION REQUIRED — Fix any [FAIL] items above before going live.\n";
    exit(1);
}

echo "Result: READY FOR PRODUCTION DEPLOYMENT.\n";
exit(0);
