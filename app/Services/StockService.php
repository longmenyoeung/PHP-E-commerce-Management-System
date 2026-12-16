<?php

namespace App\Services;

use App\Core\Database;
use App\Models\StockMovement;
use Exception;

class StockService
{
    public const MANUAL_TYPES = [
        'purchase' => 'Purchase / Supplier Restock (+)',
        'adjustment_in' => 'Manual Stock In (+)',
        'adjustment_out' => 'Manual Stock Out / Damage (-)',
        'return_in' => 'Customer Return (+)',
    ];

    public function recordMovement(array $data, ?int $userId = null): array
    {
        $productId = (int) ($data['product_id'] ?? 0);
        $type = (string) ($data['type'] ?? '');
        $quantity = (int) ($data['quantity'] ?? 0);
        $unitCost = isset($data['unit_cost']) && $data['unit_cost'] !== '' ? round((float) $data['unit_cost'], 2) : 0.0;
        $supplierId = !empty($data['supplier_id']) ? (int) $data['supplier_id'] : null;

        if ($productId <= 0) {
            return ['ok' => false, 'message' => __('msg.stock_product_invalid')];
        }
        if (!array_key_exists($type, self::MANUAL_TYPES)) {
            return ['ok' => false, 'message' => __('msg.stock_type_invalid')];
        }
        if ($quantity <= 0) {
            return ['ok' => false, 'message' => __('msg.stock_qty_pos')];
        }
        if ($unitCost < 0) {
            return ['ok' => false, 'message' => __('msg.stock_cost_neg')];
        }

        $isOut = ($type === 'adjustment_out');
        $delta = $isOut ? -$quantity : $quantity;

        Database::beginTransaction();
        try {
            $product = Database::fetch('SELECT id, name, stock, cost_price FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                throw new Exception(__('msg.prod_not_found'));
            }

            $before = (int) $product['stock'];
            $after = $before + $delta;
            if ($after < 0) {
                throw new Exception(__('msg.stock_insufficient', ['stock' => $before]));
            }

            Database::execute('UPDATE products SET stock = ? WHERE id = ?', [$after, $productId]);

            if ($type === 'purchase' && $unitCost > 0) {
                Database::execute('UPDATE products SET cost_price = ? WHERE id = ?', [$unitCost, $productId]);
            } elseif ($unitCost <= 0) {
                $unitCost = (float) ($product['cost_price'] ?? 0);
            }

            StockMovement::create([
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
            return ['ok' => true, 'message' => __('msg.stock_recorded', ['name' => $product['name'], 'before' => $before, 'after' => $after])];
        } catch (Exception $e) {
            Database::rollBack();
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
