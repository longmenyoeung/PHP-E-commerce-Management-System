<?php

/**
 * Supplier Class
 *
 * Manages supplier CRUD and purchase statistics.
 */
class Supplier
{
    public static function all(): array
    {
        return Database::fetchAll(
            "SELECT s.*,
                    COUNT(sm.id) AS movement_count,
                    COALESCE(SUM(CASE WHEN sm.type = 'purchase' THEN sm.quantity_change ELSE 0 END), 0) AS units_supplied,
                    COALESCE(SUM(CASE WHEN sm.type = 'purchase' THEN sm.total_cost ELSE 0 END), 0) AS total_purchased
             FROM suppliers s
             LEFT JOIN stock_movements sm ON sm.supplier_id = s.id
             GROUP BY s.id
             ORDER BY s.name ASC"
        );
    }

    public static function active(): array
    {
        return Database::fetchAll('SELECT * FROM suppliers WHERE is_active = 1 ORDER BY name ASC');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM suppliers WHERE id = ?', [$id]);
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO suppliers (name, contact_name, email, phone, address, notes, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['contact_name'] ?: null,
                $data['email'] ?: null,
                $data['phone'] ?: null,
                $data['address'] ?: null,
                $data['notes'] ?: null,
                !empty($data['is_active']) ? 1 : 0,
            ]
        );
    }

    public static function update(int $id, array $data): int
    {
        return Database::execute(
            'UPDATE suppliers
             SET name = ?, contact_name = ?, email = ?, phone = ?, address = ?, notes = ?, is_active = ?
             WHERE id = ?',
            [
                $data['name'],
                $data['contact_name'] ?: null,
                $data['email'] ?: null,
                $data['phone'] ?: null,
                $data['address'] ?: null,
                $data['notes'] ?: null,
                !empty($data['is_active']) ? 1 : 0,
                $id,
            ]
        );
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM suppliers WHERE id = ?', [$id]);
    }
}
