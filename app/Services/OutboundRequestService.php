<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;
use Throwable;

final class OutboundRequestService
{
    private HttpClientService $httpClient;
    private ResponseInspectorService $inspector;

    public function __construct(
        ?HttpClientService $httpClient = null,
        ?ResponseInspectorService $inspector = null
    ) {
        $this->httpClient = $httpClient ?? new HttpClientService();
        $this->inspector = $inspector ?? new ResponseInspectorService();
    }

    /**
     * Execute outbound request, normalize response, and record permanent history.
     */
    public function execute(int $userId, array $config): array
    {
        // 0. Enforce platform plan quota when Paid Plans mode is active
        (new PlanService())->assertCanExecuteOutbound($userId);

        // 1. Execute through HTTP client
        $rawResult = $this->httpClient->execute($config);

        // 2. Normalize and inspect response
        $inspected = $this->inspector->inspect($rawResult);

        // 3. Persist redacted history and usage metric
        $targetHost = $rawResult['target_host'] ?? parse_url($config['url'] ?? '', PHP_URL_HOST) ?? 'unknown';
        $historyId = $this->persistHistory($userId, $config, $inspected, $targetHost);

        // 4. Record usage event
        $this->recordUsageEvent($userId, $inspected);

        $inspected['history_id'] = $historyId;
        return $inspected;
    }

    private function persistHistory(int $userId, array $config, array $inspected, string $targetHost): ?int
    {
        try {
            $pdo = Database::getConnection();

            $method = strtoupper(trim((string) ($config['method'] ?? 'GET')));
            $redactedUrl = $this->redactUrl((string) ($config['url'] ?? ''));
            $redactedHeaders = $this->redactHeaders($config['headers'] ?? []);
            $redactedBody = $this->redactBody($config['body'] ?? null);

            $stmt = $pdo->prepare(
                "INSERT INTO `request_history` (
                    `user_id`, `saved_request_id`, `method`, `target_host`,
                    `request_url_redacted`, `request_headers_redacted`, `request_body_redacted`,
                    `response_status`, `response_headers`, `response_body`,
                    `response_content_type`, `response_size_bytes`, `response_time_ms`,
                    `error_code`, `error_message_safe`, `created_at`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())"
            );

            $stmt->execute([
                $userId,
                $config['saved_request_id'] ?? null,
                $method,
                $targetHost,
                $redactedUrl,
                json_encode($redactedHeaders, JSON_UNESCAPED_SLASHES),
                $redactedBody,
                $inspected['http_status'],
                json_encode($inspected['response_headers'], JSON_UNESCAPED_SLASHES),
                $inspected['response_body'],
                $inspected['content_type'],
                $inspected['response_size_bytes'],
                $inspected['duration_ms'],
                $inspected['transport_error_code'],
                $inspected['transport_error_message_safe'],
            ]);

            return (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            Logger::error('Failed to persist request history', ['user_id' => $userId, 'error' => $e->getMessage()]);
            return null;
        }
    }

    private function recordUsageEvent(int $userId, array $inspected): void
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "INSERT INTO `usage_events` (`user_id`, `event_type`, `direction`, `http_status`, `duration_ms`, `payload_size_bytes`, `created_at`)
                 VALUES (?, 'outbound_request', 'outbound', ?, ?, ?, UTC_TIMESTAMP())"
            );
            $stmt->execute([
                $userId,
                $inspected['http_status'],
                $inspected['duration_ms'],
                $inspected['response_size_bytes'],
            ]);
        } catch (Throwable $e) {
            Logger::error('Failed to record usage event', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }
    }

    public function redactUrl(string $url): string
    {
        $parsed = parse_url($url);
        if (!$parsed || !isset($parsed['query'])) {
            return $url;
        }

        parse_str($parsed['query'], $queryParams);
        $sensitiveKeys = ['token', 'key', 'secret', 'password', 'auth', 'signature', 'access_token', 'api_key', 'apikey'];

        foreach ($queryParams as $k => $v) {
            if (in_array(strtolower((string) $k), $sensitiveKeys, true)) {
                $queryParams[$k] = '[REDACTED]';
            }
        }

        $newQuery = str_replace('%5BREDACTED%5D', '[REDACTED]', http_build_query($queryParams));
        $rebuilt = ($parsed['scheme'] ?? 'http') . '://' . ($parsed['host'] ?? '') . ($parsed['path'] ?? '');
        if (isset($parsed['port'])) {
            $rebuilt = ($parsed['scheme'] ?? 'http') . '://' . ($parsed['host'] ?? '') . ':' . $parsed['port'] . ($parsed['path'] ?? '');
        }

        return $rebuilt . '?' . $newQuery;
    }

    public function redactHeaders(array $headers): array
    {
        $sensitiveHeaderNames = ['authorization', 'cookie', 'set-cookie', 'x-api-key', 'api-key', 'apikey'];
        $cleaned = [];

        foreach ($headers as $h) {
            $k = (string) ($h['key'] ?? '');
            $v = (string) ($h['value'] ?? '');

            if (in_array(strtolower(trim($k)), $sensitiveHeaderNames, true)) {
                $cleaned[] = ['key' => $k, 'value' => '[REDACTED]'];
            } else {
                $cleaned[] = ['key' => $k, 'value' => $v];
            }
        }

        return $cleaned;
    }

    public function redactBody(?string $body): ?string
    {
        if ($body === null || $body === '') {
            return $body;
        }

        // Check if body is JSON with secrets
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $sensitiveKeys = ['password', 'secret', 'token', 'authorization', 'api_key', 'apikey'];
            array_walk_recursive($decoded, function (&$val, $key) use ($sensitiveKeys) {
                if (in_array(strtolower((string) $key), $sensitiveKeys, true)) {
                    $val = '[REDACTED]';
                }
            });
            return json_encode($decoded, JSON_UNESCAPED_SLASHES);
        }

        return $body;
    }
}
