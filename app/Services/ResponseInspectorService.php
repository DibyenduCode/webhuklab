<?php

declare(strict_types=1);

namespace App\Services;

final class ResponseInspectorService
{
    /**
     * Inspect and normalize HTTP client response.
     */
    public function inspect(array $rawResult): array
    {
        $body = (string) ($rawResult['response_body'] ?? '');
        $sizeBytes = (int) ($rawResult['response_size_bytes'] ?? strlen($body));

        $jsonValid = false;
        $jsonError = null;
        $prettyBody = $body;

        if ($body !== '') {
            $decoded = json_decode($body, true);
            if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                $jsonValid = true;
                $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if ($pretty !== false) {
                    $prettyBody = $pretty;
                }
            } else {
                $jsonError = json_last_error_msg();
            }
        }

        return [
            'http_status' => $rawResult['http_status'] ?? null,
            'status_text' => $rawResult['status_text'] ?? null,
            'response_headers' => $rawResult['response_headers'] ?? [],
            'response_body' => $body,
            'response_body_pretty' => $prettyBody,
            'content_type' => $rawResult['content_type'] ?? 'text/plain',
            'response_size_bytes' => $sizeBytes,
            'response_size_formatted' => $this->formatBytes($sizeBytes),
            'duration_ms' => (int) ($rawResult['duration_ms'] ?? 0),
            'json_valid' => $jsonValid,
            'json_error' => $jsonValid ? null : ($body !== '' ? $jsonError : null),
            'transport_error_code' => $rawResult['error_code'] ?? null,
            'transport_error_message_safe' => $rawResult['error_message_safe'] ?? null,
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return round($bytes / 1048576, 2) . ' MB';
    }
}
