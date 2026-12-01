<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class EmailOtp
{
    public const PURPOSE_EMAIL_VERIFICATION = 'email_verification';
    public const PURPOSE_PASSWORD_RESET = 'password_reset';
    public const PURPOSE_LOGIN_OTP = 'login_otp';

    public const VALID_PURPOSES = [
        self::PURPOSE_EMAIL_VERIFICATION,
        self::PURPOSE_PASSWORD_RESET,
        self::PURPOSE_LOGIN_OTP,
    ];

    public static function createOtp(?int $userId, string $email, string $purpose, int $ttlSeconds = 600): string
    {
        if (!in_array($purpose, self::VALID_PURPOSES, true)) {
            throw new \InvalidArgumentException("Invalid OTP purpose: {$purpose}");
        }

        $pdo = Database::getConnection();
        $normalizedEmail = strtolower(trim($email));
        $rawOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = self::hashOtp($normalizedEmail, $purpose, $rawOtp);

        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $ttlSeconds);

        // Invalidate any prior active OTPs for this email & purpose
        $invalidate = $pdo->prepare(
            "UPDATE `email_otps` SET `used_at` = ?
             WHERE `email` = ? AND `purpose` = ? AND `used_at` IS NULL"
        );
        $invalidate->execute([$now, $normalizedEmail, $purpose]);

        $stmt = $pdo->prepare(
            "INSERT INTO `email_otps` (`user_id`, `email`, `purpose`, `otp_hash`, `attempts`, `expires_at`, `created_at`)
             VALUES (?, ?, ?, ?, 0, ?, ?)"
        );
        $stmt->execute([$userId, $normalizedEmail, $purpose, $otpHash, $expiresAt, $now]);

        return $rawOtp;
    }

    public static function verifyAndConsume(string $email, string $purpose, string $otp, int $maxAttempts = 5): ?array
    {
        if (!in_array($purpose, self::VALID_PURPOSES, true)) {
            return null;
        }

        $pdo = Database::getConnection();
        $normalizedEmail = strtolower(trim($email));
        $cleanOtp = preg_replace('/\s+/', '', trim($otp)) ?? '';
        if ($cleanOtp === '') {
            return null;
        }

        $now = gmdate('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "SELECT * FROM `email_otps`
             WHERE `email` = ? AND `purpose` = ? AND `used_at` IS NULL AND `expires_at` > ?
             ORDER BY `id` DESC
             LIMIT 1"
        );
        $stmt->execute([$normalizedEmail, $purpose, $now]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $expectedHash = (string) $row['otp_hash'];
        $candidateHash = self::hashOtp($normalizedEmail, $purpose, $cleanOtp);

        if (!hash_equals($expectedHash, $candidateHash)) {
            $newAttempts = ((int) $row['attempts']) + 1;
            if ($newAttempts >= $maxAttempts) {
                $burn = $pdo->prepare("UPDATE `email_otps` SET `attempts` = ?, `used_at` = ? WHERE `id` = ?");
                $burn->execute([$newAttempts, $now, (int) $row['id']]);
            } else {
                $inc = $pdo->prepare("UPDATE `email_otps` SET `attempts` = ? WHERE `id` = ?");
                $inc->execute([$newAttempts, (int) $row['id']]);
            }
            return null;
        }

        $consume = $pdo->prepare("UPDATE `email_otps` SET `used_at` = ? WHERE `id` = ?");
        $consume->execute([$now, (int) $row['id']]);
        $row['used_at'] = $now;

        return $row;
    }

    private static function hashOtp(string $normalizedEmail, string $purpose, string $otp): string
    {
        return hash('sha256', $normalizedEmail . '|' . $purpose . '|' . $otp);
    }
}
