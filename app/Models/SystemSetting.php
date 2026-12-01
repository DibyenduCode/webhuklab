<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Services\CryptoService;
use PDO;
use Throwable;

final class SystemSetting
{
    public const SMTP_KEYS = [
        'smtp_enabled',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username',
        'smtp_password',
        'smtp_from_email',
        'smtp_from_name',
        'smtp_send_welcome',
        'smtp_require_verification',
        'smtp_allow_self_signed',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT `setting_value`, `is_encrypted` FROM `system_settings` WHERE `setting_key` = ? LIMIT 1"
        );
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['setting_value'] === null) {
            return $default;
        }

        if ((int) $row['is_encrypted'] === 1) {
            try {
                return CryptoService::decrypt((string) $row['setting_value']);
            } catch (Throwable $e) {
                Logger::error('Failed to decrypt system setting', ['key' => $key, 'error' => $e->getMessage()]);
                return $default;
            }
        }

        return (string) $row['setting_value'];
    }

    public static function set(string $key, ?string $value, bool $encrypt = false, ?int $updatedBy = null): bool
    {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $storedValue = $value;
        $isEncrypted = 0;

        if ($encrypt && $value !== null && $value !== '') {
            $storedValue = CryptoService::encrypt($value);
            $isEncrypted = 1;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO `system_settings` (`setting_key`, `setting_value`, `is_encrypted`, `updated_by`, `created_at`, `updated_at`)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               `setting_value` = VALUES(`setting_value`),
               `is_encrypted` = VALUES(`is_encrypted`),
               `updated_by` = VALUES(`updated_by`),
               `updated_at` = VALUES(`updated_at`)"
        );

        return $stmt->execute([$key, $storedValue, $isEncrypted, $updatedBy, $now, $now]);
    }

    public static function getMany(array $keys): array
    {
        if (empty($keys)) {
            return [];
        }

        $pdo = Database::getConnection();
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        $stmt = $pdo->prepare(
            "SELECT `setting_key`, `setting_value`, `is_encrypted`
             FROM `system_settings`
             WHERE `setting_key` IN ({$placeholders})"
        );
        $stmt->execute(array_values($keys));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $k = (string) $row['setting_key'];
            $val = $row['setting_value'];
            if ($val !== null && (int) $row['is_encrypted'] === 1) {
                try {
                    $val = CryptoService::decrypt((string) $val);
                } catch (Throwable $e) {
                    Logger::error('Failed to decrypt system setting in batch', ['key' => $k]);
                    $val = '';
                }
            }
            $result[$k] = $val;
        }

        return $result;
    }

    public static function getSmtpConfig(): array
    {
        $raw = self::getMany(self::SMTP_KEYS);
        $password = (string) ($raw['smtp_password'] ?? '');

        return [
            'enabled' => ($raw['smtp_enabled'] ?? '0') === '1',
            'host' => trim((string) ($raw['smtp_host'] ?? '')),
            'port' => (int) ($raw['smtp_port'] ?? 587) ?: 587,
            'encryption' => in_array($raw['smtp_encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true)
                ? (string) ($raw['smtp_encryption'] ?? 'tls')
                : 'tls',
            'username' => trim((string) ($raw['smtp_username'] ?? '')),
            'password' => $password,
            'has_password' => $password !== '',
            'from_email' => trim((string) ($raw['smtp_from_email'] ?? '')),
            'from_name' => trim((string) ($raw['smtp_from_name'] ?? Config::get('app.name', 'WebhookLab'))) ?: 'WebhookLab',
            'send_welcome' => ($raw['smtp_send_welcome'] ?? '1') === '1',
            'require_verification' => ($raw['smtp_require_verification'] ?? '0') === '1',
            'allow_self_signed' => ($raw['smtp_allow_self_signed'] ?? '0') === '1',
        ];
    }

    public static function getSafeSmtpConfig(): array
    {
        $cfg = self::getSmtpConfig();
        unset($cfg['password']);
        return $cfg;
    }

    public static function saveSmtpConfig(array $data, ?int $adminUserId = null): void
    {
        self::set('smtp_enabled', !empty($data['enabled']) ? '1' : '0', false, $adminUserId);
        self::set('smtp_host', trim((string) ($data['host'] ?? '')), false, $adminUserId);
        self::set('smtp_port', (string) max(1, min(65535, (int) ($data['port'] ?? 587))), false, $adminUserId);

        $enc = in_array($data['encryption'] ?? 'tls', ['tls', 'ssl', 'none'], true)
            ? (string) $data['encryption']
            : 'tls';
        self::set('smtp_encryption', $enc, false, $adminUserId);

        self::set('smtp_username', trim((string) ($data['username'] ?? '')), false, $adminUserId);
        self::set('smtp_from_email', strtolower(trim((string) ($data['from_email'] ?? ''))), false, $adminUserId);
        self::set('smtp_from_name', trim((string) ($data['from_name'] ?? 'WebhookLab')) ?: 'WebhookLab', false, $adminUserId);
        self::set('smtp_send_welcome', !empty($data['send_welcome']) ? '1' : '0', false, $adminUserId);
        self::set('smtp_require_verification', !empty($data['require_verification']) ? '1' : '0', false, $adminUserId);
        self::set('smtp_allow_self_signed', !empty($data['allow_self_signed']) ? '1' : '0', false, $adminUserId);

        if (!empty($data['clear_password'])) {
            self::set('smtp_password', '', false, $adminUserId);
        } elseif (isset($data['password']) && (string) $data['password'] !== '') {
            self::set('smtp_password', (string) $data['password'], true, $adminUserId);
        }
    }

    public static function isEmailVerificationRequired(): bool
    {
        $cfg = self::getSmtpConfig();
        return $cfg['enabled']
            && $cfg['host'] !== ''
            && filter_var($cfg['from_email'], FILTER_VALIDATE_EMAIL) !== false
            && $cfg['require_verification'];
    }
}
