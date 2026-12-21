<?php

/**
 * Expense Class
 *
 * Manages operating expense entries and totals.
 */
class Expense
{
    public const CATEGORIES = [
        'Shipping & Packaging',
        'Marketing & Ads',
        'Rent & Utilities',
        'Salaries & Labor',
        'Software & Hosting',
        'Supplies & Equipment',
        'Other',
    ];

    public static function all(array $filters = []): array
    {
        $sql = 'SELECT e.*, s.name AS supplier_name, u.name AS user_name
                FROM expenses e
                LEFT JOIN suppliers s ON s.id = e.supplier_id
                LEFT JOIN users u ON u.id = e.user_id
                WHERE 1=1';
        $params = [];

        self::applyFilters($sql, $params, $filters);
        $sql .= ' ORDER BY e.expense_date DESC, e.id DESC';

        return Database::fetchAll($sql, $params);
    }

    public static function total(array $filters = []): float
    {
        $sql = 'SELECT COALESCE(SUM(amount), 0) AS total FROM expenses e WHERE 1=1';
        $params = [];

        self::applyFilters($sql, $params, $filters);

        $row = Database::fetch($sql, $params);
        return round((float) ($row['total'] ?? 0), 2);
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO expenses (supplier_id, user_id, category, title, amount, expense_date, reference, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                !empty($data['supplier_id']) ? (int) $data['supplier_id'] : null,
                !empty($data['user_id']) ? (int) $data['user_id'] : null,
                $data['category'],
                $data['title'],
                round((float) $data['amount'], 2),
                $data['expense_date'],
                $data['reference'] ?: null,
                $data['notes'] ?: null,
            ]
        );
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM expenses WHERE id = ?', [$id]);
    }

    private static function applyFilters(string &$sql, array &$params, array $filters): void
    {
        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $sql .= ' AND e.category = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['from'])) {
            $sql .= ' AND e.expense_date >= ?';
            $params[] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $sql .= ' AND e.expense_date <= ?';
            $params[] = $filters['to'];
        }
    }
}
