<?php

declare(strict_types=1);

// When running under XAMPP in /htdocs/WebhookLab, route to public front controller
$publicIndex = __DIR__ . '/public/index.php';

if (is_file($publicIndex)) {
    require_once $publicIndex;
} else {
    http_response_code(500);
    echo "Front controller not found.";
}
