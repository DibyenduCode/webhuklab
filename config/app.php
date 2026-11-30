<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'WebhookLab'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => (bool) Env::get('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost/WebhookLab'), '/'),
    'key' => Env::get('APP_KEY', ''),
    'timezone' => 'UTC',
];
