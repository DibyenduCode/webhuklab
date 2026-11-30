<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Collection
{
    public static function listForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT c.*, COUNT(csr.saved_request_id) AS request_count
                FROM `collections` c
                LEFT JOIN `collection_saved_requests` csr ON c.id = csr.collection_id
                WHERE c.user_id = ?
                GROUP BY c.id
                ORDER BY c.name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `collections` WHERE `id` = ? AND `user_id` = ? LIMIT 1");
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function createForUser(int $userId, string $name): array
    {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            "INSERT INTO `collections` (`user_id`, `name`, `created_at`, `updated_at`) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$userId, trim($name), $now, $now]);
        $id = (int) $pdo->lastInsertId();

        return self::findForUser($id, $userId);
    }

    public static function updateForUser(int $id, int $userId, string $name): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE `collections` SET `name` = ?, `updated_at` = UTC_TIMESTAMP() WHERE `id` = ? AND `user_id` = ?"
        );
        $stmt->execute([trim($name), $id, $userId]);

        return $stmt->rowCount() > 0;
    }

    public static function deleteForUser(int $id, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `collections` WHERE `id` = ? AND `user_id` = ?");
        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() > 0;
    }

    public static function addSavedRequest(int $collectionId, int $savedRequestId, int $userId): bool
    {
        // Tenant check: ensure both collection and saved request belong to user
        $col = self::findForUser($collectionId, $userId);
        $req = SavedRequest::findForUser($savedRequestId, $userId);
        if (!$col || !$req) {
            return false;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO `collection_saved_requests` (`collection_id`, `saved_request_id`) VALUES (?, ?)"
        );
        return $stmt->execute([$collectionId, $savedRequestId]);
    }

    public static function removeSavedRequest(int $collectionId, int $savedRequestId, int $userId): bool
    {
        $col = self::findForUser($collectionId, $userId);
        if (!$col) {
            return false;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "DELETE FROM `collection_saved_requests` WHERE `collection_id` = ? AND `saved_request_id` = ?"
        );
        return $stmt->execute([$collectionId, $savedRequestId]);
    }

    public static function getRequestsInCollection(int $collectionId, int $userId): array
    {
        $col = self::findForUser($collectionId, $userId);
        if (!$col) {
            return [];
        }

        $pdo = Database::getConnection();
        $sql = "SELECT sr.*
                FROM `saved_requests` sr
                JOIN `collection_saved_requests` csr ON sr.id = csr.saved_request_id
                WHERE csr.collection_id = ? AND sr.user_id = ?
                ORDER BY sr.name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$collectionId, $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
