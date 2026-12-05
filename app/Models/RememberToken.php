<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;
use PDO;

final class RememberToken
{
    public const COOKIE_NAME = 'webhooklab_remember';
    public const TTL_SECONDS = 2592000; // 30 days

    public static function issueToken(int $userId, int $ttlSeconds = self::TTL_SECONDS): string
    {
        $pdo = Database::getConnection();

        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $validatorHash = hash('sha256', $validator);

        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $ttlSeconds);

        // Prune expired tokens opportunistically for this user
        $prune = $pdo->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ? AND `expires_at` <= ?");
        $prune->execute([$userId, $now]);

        $stmt = $pdo->prepare(
            "INSERT INTO `remember_tokens` (`user_id`, `selector`, `validator_hash`, `expires_at`, `created_at`)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $selector, $validatorHash, $expiresAt, $now]);

        return $selector . ':' . $validator;
    }

    public static function verifyAndRotate(string $cookieValue): ?array
    {
        $parts = explode(':', $cookieValue, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$selector, $validator] = $parts;
        if (!preg_match('/^[a-f0-9]{24}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
            return null;
        }

        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            "SELECT * FROM `remember_tokens` WHERE `selector` = ? AND `expires_at` > ? LIMIT 1"
        );
        $stmt->execute([$selector, $now]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $expectedHash = (string) $row['validator_hash'];
        $candidateHash = hash('sha256', $validator);

        if (!hash_equals($expectedHash, $candidateHash)) {
            // Possible cookie theft / replay: invalidate token immediately
            $del = $pdo->prepare("DELETE FROM `remember_tokens` WHERE `id` = ?");
            $del->execute([(int) $row['id']]);
            return null;
        }

        // Rotate validator on successful use
        $newValidator = bin2hex(random_bytes(32));
        $newHash = hash('sha256', $newValidator);
        $newExpiresTs = time() + self::TTL_SECONDS;
        $newExpiresAt = gmdate('Y-m-d H:i:s', $newExpiresTs);

        $upd = $pdo->prepare(
            "UPDATE `remember_tokens` SET `validator_hash` = ?, `expires_at` = ? WHERE `id` = ?"
        );
        $upd->execute([$newHash, $newExpiresAt, (int) $row['id']]);

        return [
            'user_id' => (int) $row['user_id'],
            'cookie_value' => $selector . ':' . $newValidator,
            'expires_at_ts' => $newExpiresTs,
        ];
    }

    public static function revokeByCookieValue(?string $cookieValue): void
    {
        if (!$cookieValue || !str_contains($cookieValue, ':')) {
            return;
        }

        [$selector] = explode(':', $cookieValue, 2);
        if (!preg_match('/^[a-f0-9]{24}$/', $selector)) {
            return;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `remember_tokens` WHERE `selector` = ?");
        $stmt->execute([$selector]);
    }

    public static function revokeAllForUser(int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `remember_tokens` WHERE `user_id` = ?");
        $stmt->execute([$userId]);
    }

    public static function setCookie(string $value, int $expiresTs): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $sessionConfig = Config::get('security.session', []);
        $secure = !empty($sessionConfig['secure'])
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(self::COOKIE_NAME, $value, [
            'expires' => $expiresTs,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => (string) ($sessionConfig['samesite'] ?? 'Lax'),
        ]);
    }

    public static function clearCookie(): void
    {
        if (isset($_COOKIE[self::COOKIE_NAME])) {
            unset($_COOKIE[self::COOKIE_NAME]);
        }

        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $sessionConfig = Config::get('security.session', []);
        $secure = !empty($sessionConfig['secure'])
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(self::COOKIE_NAME, '', [
            'expires' => time() - 42000,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => (string) ($sessionConfig['samesite'] ?? 'Lax'),
        ]);
    }
}
