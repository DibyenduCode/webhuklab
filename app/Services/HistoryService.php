<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RequestHistory;
use RuntimeException;

final class HistoryService
{
    public function getHistory(int $userId, array $filters = [], int $page = 1, int $perPage = 25): array
    {
        return RequestHistory::listForUser($userId, $filters, $page, $perPage);
    }

    public function getDetail(int $id, int $userId): array
    {
        $record = RequestHistory::findForUser($id, $userId);
        if (!$record) {
            throw new RuntimeException('History record not found or inaccessible.');
        }

        // Decode JSON columns
        $record['request_headers_parsed'] = json_decode((string) ($record['request_headers_redacted'] ?? '[]'), true) ?: [];
        $record['response_headers_parsed'] = json_decode((string) ($record['response_headers'] ?? '[]'), true) ?: [];

        return $record;
    }

    public function delete(int $id, int $userId): bool
    {
        return RequestHistory::deleteForUser($id, $userId);
    }

    public function clearAll(int $userId): int
    {
        return RequestHistory::clearForUser($userId);
    }

    /**
     * Reconstruct request configuration from historical record for replay.
     */
    public function getReplayConfig(int $id, int $userId): array
    {
        $record = $this->getDetail($id, $userId);

        $parsedHeaders = $record['request_headers_parsed'];
        $hasRedactedSecret = false;

        $reconstructedHeaders = [];
        foreach ($parsedHeaders as $h) {
            $val = (string) ($h['value'] ?? '');
            if ($val === '[REDACTED]') {
                $hasRedactedSecret = true;
            }
            $reconstructedHeaders[] = $h;
        }

        $url = (string) $record['request_url_redacted'];
        if (str_contains($url, '[REDACTED]')) {
            $hasRedactedSecret = true;
        }

        return [
            'method' => $record['method'],
            'url' => $url,
            'headers' => $reconstructedHeaders,
            'body' => $record['request_body_redacted'],
            'body_type' => $this->inferBodyType($record['request_body_redacted']),
            'secrets_redacted' => $hasRedactedSecret,
            'warning' => $hasRedactedSecret
                ? 'Sensitive authorization credentials or query tokens were redacted in history. Please review or re-enter them before replaying.'
                : null,
        ];
    }

    private function inferBodyType(?string $body): string
    {
        if ($body === null || $body === '') {
            return 'none';
        }
        json_decode($body);
        if (json_last_error() === JSON_ERROR_NONE) {
            return 'json';
        }
        return 'raw';
    }
}
