<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class User
{
    public int $id;
    public string $name;
    public string $email;
    public string $password_hash;
    public string $role;
    public string $status;
    public ?int $plan_id;
    public ?string $plan_assigned_at;
    public ?string $email_verified_at;
    public ?string $last_login_at;
    public string $created_at;
    public string $updated_at;

    public static function fromArray(array $data): self
    {
        $user = new self();
        $user->id = (int) $data['id'];
        $user->name = (string) $data['name'];
        $user->email = (string) $data['email'];
        $user->password_hash = (string) ($data['password_hash'] ?? '');
        $user->role = (string) ($data['role'] ?? 'user');
        $user->status = (string) ($data['status'] ?? 'active');
        $user->plan_id = isset($data['plan_id']) && $data['plan_id'] !== null ? (int) $data['plan_id'] : null;
        $user->plan_assigned_at = $data['plan_assigned_at'] ?? null;
        $user->email_verified_at = $data['email_verified_at'] ?? null;
        $user->last_login_at = $data['last_login_at'] ?? null;
        $user->created_at = (string) $data['created_at'];
        $user->updated_at = (string) $data['updated_at'];
        return $user;
    }

    public static function findById(int $id): ?self
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $data = $stmt->fetch();

        return $data ? self::fromArray($data) : null;
    }

    public static function findByEmail(string $email): ?self
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `email` = ? LIMIT 1");
        $stmt->execute([strtolower(trim($email))]);
        $data = $stmt->fetch();

        return $data ? self::fromArray($data) : null;
    }

    public static function create(array $data): self
    {
        $pdo = Database::getConnection();
        $now = gmdate('Y-m-d H:i:s');

        $stmt = $pdo->prepare(
            "INSERT INTO `users` (`name`, `email`, `password_hash`, `role`, `status`, `created_at`, `updated_at`)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            trim($data['name']),
            strtolower(trim($data['email'])),
            $data['password_hash'],
            $data['role'] ?? 'user',
            $data['status'] ?? 'active',
            $now,
            $now,
        ]);

        $id = (int) $pdo->lastInsertId();
        return self::findById($id);
    }

    public static function update(int $id, array $data): bool
    {
        $pdo = Database::getConnection();
        $fields = [];
        $values = [];

        foreach ($data as $col => $val) {
            $allowed = ['name', 'email', 'password_hash', 'role', 'status', 'plan_id', 'plan_assigned_at', 'email_verified_at', 'last_login_at'];
            if (in_array($col, $allowed, true)) {
                $fields[] = "`{$col}` = ?";
                $values[] = $col === 'email' ? strtolower(trim((string) $val)) : $val;
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "`updated_at` = ?";
        $values[] = gmdate('Y-m-d H:i:s');
        $values[] = $id;

        $sql = "UPDATE `users` SET " . implode(', ', $fields) . " WHERE `id` = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($values);
    }

    public static function updateLastLogin(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE `users` SET `last_login_at` = ? WHERE `id` = ?");
        return $stmt->execute([gmdate('Y-m-d H:i:s'), $id]);
    }

    public static function markEmailVerified(int $id): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        return self::update($id, ['email_verified_at' => $now]);
    }

    public static function deleteAccount(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM `users` WHERE `id` = ?");
        return $stmt->execute([$id]);
    }

    public function toSafeArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'status' => $this->status,
            'plan_id' => $this->plan_id,
            'plan_assigned_at' => $this->plan_assigned_at,
            'email_verified_at' => $this->email_verified_at,
            'last_login_at' => $this->last_login_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
