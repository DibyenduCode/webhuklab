<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use RuntimeException;

final class CryptoService
{
    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'v1:';

    public static function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }

        $key = self::deriveKey();
        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Failed to encrypt sensitive setting value.');
        }

        return self::PREFIX
            . base64_encode($iv) . ':'
            . base64_encode($tag) . ':'
            . base64_encode($ciphertext);
    }

    public static function decrypt(?string $payload): string
    {
        if ($payload === null || $payload === '') {
            return '';
        }

        if (!str_starts_with($payload, self::PREFIX)) {
            return $payload;
        }

        $parts = explode(':', substr($payload, strlen(self::PREFIX)), 3);
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed encrypted payload.');
        }

        $iv = base64_decode($parts[0], true);
        $tag = base64_decode($parts[1], true);
        $ciphertext = base64_decode($parts[2], true);

        if ($iv === false || $tag === false || $ciphertext === false) {
            throw new RuntimeException('Invalid base64 encoding in encrypted payload.');
        }

        $key = self::deriveKey();
        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('Failed to decrypt setting payload (key mismatch or tampered data).');
        }

        return $plaintext;
    }

    private static function deriveKey(): string
    {
        $appKey = (string) Config::get('app.key', '');
        if ($appKey === '') {
            if (Config::get('app.env') === 'production') {
                Logger::warning('APP_KEY is empty in production; using fallback key derivation');
            }
            $appKey = (string) Config::get('database.connections.mysql.database', 'webhooklab') . '|webhooklab-local-key';
        }

        return hash('sha256', $appKey, true);
    }
}
