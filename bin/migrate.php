<?php

declare(strict_types=1);

$baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR;

require_once $baseDir . 'app/Core/Autoloader.php';
\App\Core\Autoloader::register($baseDir);

\App\Core\Env::load($baseDir . '.env');
\App\Core\Config::init($baseDir . 'config');
\App\Core\Logger::init($baseDir . 'storage');

require_once $baseDir . 'database/Migration.php';

echo "=== WebhookLab Database Migrations ===\n";

try {
    $runner = new \App\Core\MigrationRunner($baseDir . 'database/migrations');
    $executed = $runner->run();

    if (empty($executed)) {
        echo "No new migrations to run. Database is up to date.\n";
    } else {
        foreach ($executed as $mig) {
            echo " [OK] Migrated: {$mig}\n";
        }
        echo "Successfully executed " . count($executed) . " migration(s).\n";
    }
} catch (Throwable $e) {
    echo " [ERROR] " . $e->getMessage() . "\n";
    exit(1);
}
