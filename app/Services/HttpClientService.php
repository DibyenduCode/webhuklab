<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;

final class HttpClientService
{
    private UrlSafetyService $urlSafetyService;

    public function __construct(?UrlSafetyService $urlSafetyService = null)
    {
        $this->urlSafetyService = $urlSafetyService ?? new UrlSafetyService();
    }

    /**
     * Execute an outbound HTTP request safely.
     *
     * @param array{
     *   method: string,
     *   url: string,
     *   query?: array<array{key: string, value: string}>,
     *   headers?: array<array{key: string, value: string}>,
     *   body_type?: string,
     *   body?: ?string,
     *   auth?: array{type: string, token?: string, username?: string, password?: string}
     * } $config
     * @return array
     */
    public function execute(array $config): array
    {
        $rawUrl = trim((string) ($config['url'] ?? ''));
        $method = strtoupper(trim((string) ($config['method'] ?? 'GET')));

        // Append query parameters if present
        $fullUrl = $this->buildUrlWithQuery($rawUrl, $config['query'] ?? []);

        // 1. URL Safety and SSRF Validation
        $safety = $this->urlSafetyService->validateUrl($fullUrl);
        if (!$safety['safe']) {
            return [
                'http_status' => null,
                'status_text' => null,
                'response_headers' => [],
                'response_body' => '',
                'content_type' => null,
                'response_size_bytes' => 0,
                'duration_ms' => 0,
                'target_host' => parse_url($fullUrl, PHP_URL_HOST) ?? 'unknown',
                'error_code' => $safety['error_code'],
                'error_message_safe' => $safety['error_message'],
            ];
        }

        $host = $safety['host'];
        $port = $safety['port'];
        $resolvedIp = $safety['resolved_ip'];

        // 2. Prepare cURL Options
        $connectTimeout = (int) Config::get('security.limits.outbound_connect_timeout', 5);
        $totalTimeout = (int) Config::get('security.limits.outbound_total_timeout', 20);
        $maxResponseBytes = (int) Config::get('security.limits.outbound_max_response_bytes', 2097152); // 2MB
        $maxRequestBytes = (int) Config::get('security.limits.outbound_max_request_bytes', 1048576); // 1MB

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $fullUrl);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false); // We handle buffering via write function
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false); // Explicitly reject redirects
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $totalTimeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_USERAGENT, 'WebhookLab/1.0 (Outbound Webhook Tester)');

        // DNS Pinning via CURLOPT_RESOLVE to prevent DNS rebinding
        if ($resolvedIp !== null) {
            curl_setopt($ch, CURLOPT_RESOLVE, ["{$host}:{$port}:{$resolvedIp}"]);
        }

        // Prepare request headers and auth
        $preparedHeaders = $this->prepareHeaders($config);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $preparedHeaders);

        // Prepare request body
        $body = $config['body'] ?? '';
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !empty($body)) {
            if (strlen($body) > $maxRequestBytes) {
                curl_close($ch);
                return [
                    'http_status' => null,
                    'status_text' => null,
                    'response_headers' => [],
                    'response_body' => '',
                    'content_type' => null,
                    'response_size_bytes' => 0,
                    'duration_ms' => 0,
                    'target_host' => $host,
                    'error_code' => 'INVALID_REQUEST',
                    'error_message_safe' => "Request payload size exceeds maximum limit of " . round($maxRequestBytes / 1024) . " KB.",
                ];
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        // Buffer response body safely with size limit cap
        $responseBody = '';
        $tooLarge = false;

        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) use (&$responseBody, $maxResponseBytes, &$tooLarge) {
            $len = strlen($chunk);
            if (strlen($responseBody) + $len > $maxResponseBytes) {
                $tooLarge = true;
                return 0; // Abort download immediately
            }
            $responseBody .= $chunk;
            return $len;
        });

        // Capture response headers safely
        $responseHeaders = [];
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $headerLine) use (&$responseHeaders) {
            $len = strlen($headerLine);
            $trimmed = trim($headerLine);
            if ($trimmed === '' || str_starts_with($trimmed, 'HTTP/')) {
                return $len;
            }

            if (str_contains($trimmed, ':')) {
                [$key, $value] = explode(':', $trimmed, 2);
                $name = strtolower(trim($key));
                $responseHeaders[$name] = trim($value);
            }
            return $len;
        });

        // 3. Execute Request
        $startTime = hrtime(true);
        $result = curl_exec($ch);
        $endTime = hrtime(true);
        $durationMs = (int) round(($endTime - $startTime) / 1e+6);

        if ($tooLarge) {
            curl_close($ch);
            return [
                'http_status' => null,
                'status_text' => null,
                'response_headers' => $responseHeaders,
                'response_body' => '',
                'content_type' => null,
                'response_size_bytes' => 0,
                'duration_ms' => $durationMs,
                'target_host' => $host,
                'error_code' => 'RESPONSE_TOO_LARGE',
                'error_message_safe' => 'Target response exceeded maximum allowed size of 2 MB.',
            ];
        }

        if ($result === false) {
            $errno = curl_errno($ch);
            curl_close($ch);
            $transportError = $this->mapCurlError($errno);

            return [
                'http_status' => null,
                'status_text' => null,
                'response_headers' => $responseHeaders,
                'response_body' => '',
                'content_type' => null,
                'response_size_bytes' => 0,
                'duration_ms' => $durationMs,
                'target_host' => $host,
                'error_code' => $transportError['code'],
                'error_message_safe' => $transportError['message'],
            ];
        }

        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string) (curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: ($responseHeaders['content-type'] ?? 'text/plain'));
        $sizeBytes = strlen($responseBody);
        curl_close($ch);

        return [
            'http_status' => $httpStatus,
            'status_text' => $this->getStatusText($httpStatus),
            'response_headers' => $responseHeaders,
            'response_body' => $responseBody,
            'content_type' => $contentType,
            'response_size_bytes' => $sizeBytes,
            'duration_ms' => $durationMs,
            'target_host' => $host,
            'error_code' => null,
            'error_message_safe' => null,
        ];
    }

    private function buildUrlWithQuery(string $url, array $queryParams): string
    {
        if (empty($queryParams)) {
            return $url;
        }

        $queryPairs = [];
        foreach ($queryParams as $param) {
            $k = trim((string) ($param['key'] ?? ''));
            if ($k !== '') {
                $v = (string) ($param['value'] ?? '');
                $queryPairs[] = urlencode($k) . '=' . urlencode($v);
            }
        }

        if (empty($queryPairs)) {
            return $url;
        }

        $queryString = implode('&', $queryPairs);
        return str_contains($url, '?') ? "{$url}&{$queryString}" : "{$url}?{$queryString}";
    }

    private function prepareHeaders(array $config): array
    {
        $headers = [];
        $hasContentType = false;

        // Custom headers
        if (!empty($config['headers']) && is_array($config['headers'])) {
            foreach ($config['headers'] as $h) {
                $k = trim((string) ($h['key'] ?? ''));
                $v = trim((string) ($h['value'] ?? ''));

                // Prevent CRLF injection
                if ($k === '' || preg_match('/[\r\n]/', $k) || preg_match('/[\r\n]/', $v)) {
                    continue;
                }

                if (strtolower($k) === 'content-type') {
                    $hasContentType = true;
                }

                $headers[] = "{$k}: {$v}";
            }
        }

        // Body type default Content-Type
        $bodyType = $config['body_type'] ?? 'none';
        if (!$hasContentType) {
            if ($bodyType === 'json') {
                $headers[] = 'Content-Type: application/json';
            } elseif ($bodyType === 'x-www-form-urlencoded') {
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            }
        }

        // Authentication Presets
        $auth = $config['auth'] ?? [];
        $authType = $auth['type'] ?? 'none';

        if ($authType === 'bearer' && !empty($auth['token'])) {
            $token = trim((string) $auth['token']);
            if (!preg_match('/[\r\n]/', $token)) {
                $headers[] = "Authorization: Bearer {$token}";
            }
        } elseif ($authType === 'basic' && (!empty($auth['username']) || !empty($auth['password']))) {
            $user = trim((string) ($auth['username'] ?? ''));
            $pass = (string) ($auth['password'] ?? '');
            $encoded = base64_encode("{$user}:{$pass}");
            $headers[] = "Authorization: Basic {$encoded}";
        }

        return $headers;
    }

    private function mapCurlError(int $errno): array
    {
        return match ($errno) {
            CURLE_COULDNT_RESOLVE_HOST => [
                'code' => 'DNS_ERROR',
                'message' => 'Could not resolve the target domain name via DNS.',
            ],
            CURLE_COULDNT_CONNECT => [
                'code' => 'CONNECTION_REFUSED',
                'message' => 'Connection to destination refused or port is closed.',
            ],
            CURLE_OPERATION_TIMEDOUT => [
                'code' => 'REQUEST_TIMEOUT',
                'message' => 'The request timed out before receiving a response.',
            ],
            CURLE_SSL_CONNECT_ERROR,
            CURLE_PEER_FAILED_VERIFICATION,
            CURLE_SSL_CERTPROBLEM,
            CURLE_SSL_CIPHER => [
                'code' => 'TLS_ERROR',
                'message' => 'TLS / SSL handshake or certificate verification failed.',
            ],
            default => [
                'code' => 'TRANSPORT_ERROR',
                'message' => 'A transport error occurred while attempting to contact the target.',
            ],
        };
    }

    private function getStatusText(int $code): string
    {
        $statusTexts = [
            200 => 'OK', 201 => 'Created', 202 => 'Accepted', 204 => 'No Content',
            301 => 'Moved Permanently', 302 => 'Found', 304 => 'Not Modified',
            400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found',
            405 => 'Method Not Allowed', 408 => 'Request Timeout', 409 => 'Conflict',
            422 => 'Unprocessable Entity', 429 => 'Too Many Requests',
            500 => 'Internal Server Error', 502 => 'Bad Gateway', 503 => 'Service Unavailable',
            504 => 'Gateway Timeout',
        ];

        return $statusTexts[$code] ?? 'HTTP Status';
    }
}
