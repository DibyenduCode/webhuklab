<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'session' => [
        'name' => (string) Env::get('SESSION_NAME', 'webhooklab_session'),
        'lifetime' => (int) Env::get('SESSION_LIFETIME', 7200),
        'secure' => (bool) Env::get('SESSION_SECURE_COOKIE', false),
        'httponly' => true,
        'samesite' => (string) Env::get('SESSION_SAMESITE', 'Lax'),
    ],
    'limits' => [
        'outbound_connect_timeout' => (int) Env::get('OUTBOUND_CONNECT_TIMEOUT', 5),
        'outbound_total_timeout' => (int) Env::get('OUTBOUND_TOTAL_TIMEOUT', 20),
        'outbound_max_request_bytes' => (int) Env::get('OUTBOUND_MAX_REQUEST_BYTES', 1048576), // 1MB
        'outbound_max_response_bytes' => (int) Env::get('OUTBOUND_MAX_RESPONSE_BYTES', 2097152), // 2MB
        'catcher_max_body_bytes' => (int) Env::get('CATCHER_MAX_BODY_BYTES', 1048576), // 1MB
        'rate_limit_window' => (int) Env::get('RATE_LIMIT_WINDOW_SECONDS', 60),
        'rate_limit_max' => (int) Env::get('RATE_LIMIT_MAX_REQUESTS', 60),
        'allowed_outbound_ports' => array_map('intval', explode(',', (string) Env::get('OUTBOUND_ALLOWED_PORTS', '80,443'))),
    ],
];
