<?php

/**
 * User Class
 *
 * Manages user queries and admin role/status updates.
 */
class User
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT id, name, email, role, phone, address, is_active, created_at
             FROM users
             ORDER BY id DESC'
        );
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO users (name, email, password, role, phone, address, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['email'],
                $data['password'],
                $data['role'] ?? 'customer',
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['is_active'] ?? 1,
            ]
        );
    }

    public static function updateRoleAndStatus(int $id, string $role, int $isActive): int
    {
        return Database::execute(
            'UPDATE users SET role = ?, is_active = ? WHERE id = ?',
            [$role, $isActive, $id]
        );
    }

    public static function countAll(): int
    {
        $row = Database::fetch('SELECT COUNT(*) AS total FROM users');
        return (int) ($row['total'] ?? 0);
    }
}
