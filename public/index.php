<?php

declare(strict_types=1);

// Prevent direct execution outside WebhookLab root
$baseDir = dirname(__DIR__);

require_once $baseDir . '/app/Core/App.php';

\App\Core\App::run($baseDir);
