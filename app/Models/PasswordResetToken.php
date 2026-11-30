<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class PasswordResetToken
{
    public static function createToken(int $userId, int $lifetimeSeconds = 3600): string
    {
        $pdo = Database::getConnection();
        // Generate high entropy 32-byte raw token
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $lifetimeSeconds);

        // Invalidate prior unused tokens for this user
        $stmt = $pdo->prepare("DELETE FROM `password_reset_tokens` WHERE `user_id` = ?");
        $stmt->execute([$userId]);

        $stmt = $pdo->prepare(
            "INSERT INTO `password_reset_tokens` (`user_id`, `token_hash`, `expires_at`, `created_at`)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $tokenHash, $expiresAt, $now]);

        return $rawToken;
    }

    public static function verifyToken(string $rawToken): ?array
    {
        $pdo = Database::getConnection();
        $tokenHash = hash('sha256', $rawToken);
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            "SELECT * FROM `password_reset_tokens`
             WHERE `token_hash` = ? AND `used_at` IS NULL AND `expires_at` > ?
             LIMIT 1"
        );
        $stmt->execute([$tokenHash, $now]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function markAsUsed(int $tokenId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE `password_reset_tokens` SET `used_at` = ? WHERE `id` = ?");
        return $stmt->execute([gmdate('Y-m-d H:i:s'), $tokenId]);
    }
}
