<?php

/**
 * StockMovement Class
 *
 * Logs and queries inventory movements (purchases, sales, adjustments, returns).
 */
class StockMovement
{
    public const MANUAL_TYPES = ['purchase', 'adjustment_in', 'adjustment_out', 'return_in'];

    public static function all(array $filters = []): array
    {
        $sql = 'SELECT sm.*,
                       p.name AS product_name,
                       p.sku AS product_sku,
                       s.name AS supplier_name,
                       u.name AS user_name
                FROM stock_movements sm
                INNER JOIN products p ON p.id = sm.product_id
                LEFT JOIN suppliers s ON s.id = sm.supplier_id
                LEFT JOIN users u ON u.id = sm.user_id
                WHERE 1=1';
        $params = [];

        self::applyFilters($sql, $params, $filters);
        $sql .= ' ORDER BY sm.created_at DESC, sm.id DESC LIMIT 200';

        return Database::fetchAll($sql, $params);
    }

    public static function summary(array $filters = []): array
    {
        $sql = "SELECT
                    COUNT(*) AS movement_count,
                    COALESCE(SUM(CASE WHEN quantity_change > 0 THEN quantity_change ELSE 0 END), 0) AS units_in,
                    COALESCE(SUM(CASE WHEN quantity_change < 0 THEN ABS(quantity_change) ELSE 0 END), 0) AS units_out,
                    COALESCE(SUM(CASE WHEN type = 'purchase' THEN total_cost ELSE 0 END), 0) AS purchase_cost
                FROM stock_movements sm
                WHERE 1=1";
        $params = [];

        self::applyFilters($sql, $params, $filters);

        $row = Database::fetch($sql, $params) ?: [];
        return [
            'movement_count' => (int) ($row['movement_count'] ?? 0),
            'units_in' => (int) ($row['units_in'] ?? 0),
            'units_out' => (int) ($row['units_out'] ?? 0),
            'purchase_cost' => round((float) ($row['purchase_cost'] ?? 0), 2),
        ];
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO stock_movements (
                product_id, supplier_id, order_id, user_id, type,
                quantity_change, quantity_before, quantity_after,
                unit_cost, total_cost, reference, notes
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                (int) $data['product_id'],
                !empty($data['supplier_id']) ? (int) $data['supplier_id'] : null,
                !empty($data['order_id']) ? (int) $data['order_id'] : null,
                !empty($data['user_id']) ? (int) $data['user_id'] : null,
                $data['type'],
                (int) $data['quantity_change'],
                (int) $data['quantity_before'],
                (int) $data['quantity_after'],
                round((float) ($data['unit_cost'] ?? 0), 2),
                round((float) ($data['total_cost'] ?? 0), 2),
                $data['reference'] ?: null,
                $data['notes'] ?: null,
            ]
        );
    }

    public static function recordManual(array $data, ?int $userId = null): array
    {
        $productId = (int) ($data['product_id'] ?? 0);
        $type = (string) ($data['type'] ?? '');
        $quantity = (int) ($data['quantity'] ?? 0);
        $unitCost = isset($data['unit_cost']) && $data['unit_cost'] !== '' ? round((float) $data['unit_cost'], 2) : 0.0;
        $supplierId = !empty($data['supplier_id']) ? (int) $data['supplier_id'] : null;

        if ($productId <= 0) {
            return ['ok' => false, 'message' => lang('msg.stock_product_invalid')];
        }
        if (!in_array($type, self::MANUAL_TYPES, true)) {
            return ['ok' => false, 'message' => lang('msg.stock_type_invalid')];
        }
        if ($quantity <= 0) {
            return ['ok' => false, 'message' => lang('msg.stock_qty_pos')];
        }
        if ($unitCost < 0) {
            return ['ok' => false, 'message' => lang('msg.stock_cost_neg')];
        }

        $delta = ($type === 'adjustment_out') ? -$quantity : $quantity;

        Database::beginTransaction();
        try {
            $product = Database::fetch('SELECT id, name, stock, cost_price FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                throw new Exception(lang('msg.prod_not_found'));
            }

            $before = (int) $product['stock'];
            $after = $before + $delta;
            if ($after < 0) {
                throw new Exception(lang('msg.stock_insufficient', ['stock' => $before]));
            }

            Database::execute('UPDATE products SET stock = ? WHERE id = ?', [$after, $productId]);

            if ($type === 'purchase' && $unitCost > 0) {
                Database::execute('UPDATE products SET cost_price = ? WHERE id = ?', [$unitCost, $productId]);
            } elseif ($unitCost <= 0) {
                $unitCost = (float) ($product['cost_price'] ?? 0);
            }

            self::create([
                'product_id' => $productId,
                'supplier_id' => $supplierId,
                'user_id' => $userId,
                'type' => $type,
                'quantity_change' => $delta,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_cost' => $unitCost,
                'total_cost' => round($quantity * $unitCost, 2),
                'reference' => trim((string) ($data['reference'] ?? '')),
                'notes' => trim((string) ($data['notes'] ?? '')),
            ]);

            Database::commit();
            return ['ok' => true, 'message' => lang('msg.stock_recorded', ['name' => $product['name'], 'before' => $before, 'after' => $after])];
        } catch (Exception $e) {
            Database::rollBack();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private static function applyFilters(string &$sql, array &$params, array $filters): void
    {
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $sql .= ' AND sm.type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['product_id'])) {
            $sql .= ' AND sm.product_id = ?';
            $params[] = (int) $filters['product_id'];
        }
        if (!empty($filters['supplier_id'])) {
            $sql .= ' AND sm.supplier_id = ?';
            $params[] = (int) $filters['supplier_id'];
        }
        if (!empty($filters['from'])) {
            $sql .= ' AND sm.created_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $sql .= ' AND sm.created_at <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }
    }
}
