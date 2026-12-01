<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Models\CapturedEvent;
use App\Models\CatcherEndpoint;
use RuntimeException;
use Throwable;

final class CatcherService
{
    /**
     * Create a new Catcher endpoint with high-entropy token.
     */
    public function createCatcher(
        int $userId,
        string $name,
        array $allowedMethods = ['POST', 'GET'],
        int $responseStatus = 200,
        string $contentType = 'application/json',
        ?string $responseBody = null
    ): array {
        // Enforce platform plan quota when Paid Plans mode is active
        (new PlanService())->assertCanCreateCatcher($userId);

        // High-entropy 32-byte (64 hex chars) raw token
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $endpoint = CatcherEndpoint::create(
            $userId,
            $name,
            $tokenHash,
            $allowedMethods,
            $responseStatus,
            $contentType,
            $responseBody
        );

        $endpoint['raw_token'] = $rawToken;
        $endpoint['public_url'] = Config::get('app.url') . '/catch/' . $rawToken;

        return $endpoint;
    }

    /**
     * Rotate catcher token, immediately invalidating the previous token.
     */
    public function rotateToken(int $id, int $userId): array
    {
        $ep = CatcherEndpoint::findForUser($id, $userId);
        if (!$ep) {
            throw new RuntimeException('Catcher endpoint not found or inaccessible.');
        }

        $newRawToken = bin2hex(random_bytes(32));
        $newTokenHash = hash('sha256', $newRawToken);

        CatcherEndpoint::updateTokenHash($id, $userId, $newTokenHash);

        Logger::security('Catcher token rotated', ['catcher_id' => $id, 'user_id' => $userId]);

        return [
            'raw_token' => $newRawToken,
            'public_url' => Config::get('app.url') . '/catch/' . $newRawToken,
        ];
    }

    /**
     * Public inbound webhook catcher handler.
     */
    public function handleInbound(string $rawToken, Request $request): Response
    {
        $response = new Response();

        // 1. Validate Token Format and Hash Lookup
        if (!preg_match('/^[a-f0-9]{64}$/i', $rawToken)) {
            return $response->error('Invalid catcher URL format.', 'NOT_FOUND', 404);
        }

        $tokenHash = hash('sha256', $rawToken);
        $endpoint = CatcherEndpoint::findByTokenHash($tokenHash);

        if (!$endpoint) {
            return $response->error('Catcher endpoint not found.', 'NOT_FOUND', 404);
        }

        if (empty($endpoint['is_active'])) {
            return $response->error('This webhook catcher endpoint has been deactivated.', 'ENDPOINT_DEACTIVATED', 410);
        }

        // 2. Validate HTTP Method
        $method = $request->getMethod();
        $allowedMethods = json_decode((string) ($endpoint['allowed_methods'] ?? '[]'), true) ?: ['POST', 'GET'];

        if (!in_array($method, $allowedMethods, true)) {
            $response->setHeader('Allow', implode(', ', $allowedMethods));
            return $response->error("Method {$method} is not allowed for this catcher endpoint.", 'METHOD_NOT_ALLOWED', 405);
        }

        // 3. Validate Body Size Limit
        $maxBodyBytes = (int) Config::get('security.limits.catcher_max_body_bytes', 1048576); // 1MB
        $rawBody = $request->getRawBody();
        $bodySize = strlen($rawBody);

        if ($bodySize > $maxBodyBytes) {
            return $response->error('Payload size exceeds 1 MB limit.', 'PAYLOAD_TOO_LARGE', 413);
        }

        // 4. Rate Limiting Check (per catcher endpoint)
        if ($this->isRateLimited((int) $endpoint['id'])) {
            return $response->error('Rate limit exceeded. Please slow down.', 'RATE_LIMITED', 429);
        }

        // 5. Redact Sensitive Headers & Anonymize IP
        $redactedHeaders = $this->redactInboundHeaders($request->getHeaders());
        $sourceIpHash = $this->hashClientIp();

        // 6. Record Captured Event
        CapturedEvent::record(
            (int) $endpoint['id'],
            $method,
            $request->getPath(),
            $request->query(),
            $redactedHeaders,
            $rawBody,
            $request->getHeader('content-type', 'application/json'),
            $bodySize,
            $sourceIpHash
        );

        // Update endpoint last received timestamp
        CatcherEndpoint::updateLastReceived((int) $endpoint['id']);

        // Record usage event
        $this->recordInboundUsage((int) $endpoint['user_id'], $bodySize);

        // 7. Return Configured Safe Response
        $status = (int) ($endpoint['response_status'] ?? 200);
        $contentType = (string) ($endpoint['response_content_type'] ?? 'application/json');
        $respBody = (string) ($endpoint['response_body'] ?? '{"success":true}');

        $response->setStatusCode($status);
        $response->setHeader('Content-Type', $contentType);
        $response->setContent($respBody);

        return $response;
    }

    public function isRateLimited(int $catcherId, ?int $customWindowSeconds = null, ?int $customMaxAllowed = null): bool
    {
        try {
            $pdo = Database::getConnection();
            $windowSeconds = $customWindowSeconds ?? (int) Config::get('security.limits.rate_limit_window', 60);
            $maxAllowed = $customMaxAllowed ?? (int) Config::get('security.limits.rate_limit_max', 60);

            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM `captured_events`
                 WHERE `catcher_endpoint_id` = ? AND `received_at` >= (UTC_TIMESTAMP() - INTERVAL ? SECOND)"
            );
            $stmt->execute([$catcherId, $windowSeconds]);
            $count = (int) $stmt->fetchColumn();

            return $count >= $maxAllowed;
        } catch (Throwable $e) {
            return false;
        }
    }

    private function redactInboundHeaders(array $headers): array
    {
        $sensitiveKeys = ['authorization', 'cookie', 'set-cookie', 'x-api-key', 'api-key', 'apikey', 'php-auth-user', 'php-auth-pw'];
        $cleaned = [];

        foreach ($headers as $k => $v) {
            if (in_array(strtolower((string) $k), $sensitiveKeys, true)) {
                $cleaned[$k] = '[REDACTED]';
            } else {
                $cleaned[$k] = $v;
            }
        }

        return $cleaned;
    }

    private function hashClientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $dailySalt = gmdate('Y-m-d') . Config::get('app.key', 'salt');
        return hash('sha256', $ip . $dailySalt);
    }

    private function recordInboundUsage(int $userId, int $sizeBytes): void
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "INSERT INTO `usage_events` (`user_id`, `event_type`, `direction`, `http_status`, `duration_ms`, `payload_size_bytes`, `created_at`)
                 VALUES (?, 'inbound_capture', 'inbound', 200, 0, ?, UTC_TIMESTAMP())"
            );
            $stmt->execute([$userId, $sizeBytes]);
        } catch (Throwable $e) {
            Logger::error('Failed to record inbound usage', ['error' => $e->getMessage()]);
        }
    }
}
