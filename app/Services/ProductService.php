<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;

/**
 * ProductService
 *
 * Handles product creation, updating, unique slugs, and image uploads.
 */
class ProductService
{
    public function create(array $data, ?array $imageFile = null): int
    {
        $imagePath = $this->handleImageUpload($imageFile);

        $costPrice = isset($data['cost_price']) && $data['cost_price'] !== '' ? (float) $data['cost_price'] : 0.00;
        $initialStock = (int) $data['stock'];

        $productId = Product::create([
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'sku' => strtoupper($data['sku']),
            'description' => $data['description'] ?? '',
            'price' => (float) $data['price'],
            'cost_price' => $costPrice,
            'stock' => $initialStock,
            'image' => $imagePath,
            'is_featured' => !empty($data['is_featured']) ? 1 : 0,
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);

        if ($initialStock > 0) {
            StockMovement::create([
                'product_id' => $productId,
                'user_id' => auth_user()['id'] ?? null,
                'type' => 'adjustment_in',
                'quantity_change' => $initialStock,
                'quantity_before' => 0,
                'quantity_after' => $initialStock,
                'unit_cost' => $costPrice,
                'total_cost' => round($initialStock * $costPrice, 2),
                'reference' => 'INIT-' . strtoupper($data['sku']),
                'notes' => 'Initial stock on product creation',
            ]);
        }

        return $productId;
    }

    public function update(int $id, array $data, ?array $imageFile = null): bool
    {
        $existing = Product::find($id);
        if (!$existing) {
            return false;
        }

        $imagePath = $existing['image'];
        if ($imageFile !== null && $imageFile['error'] === UPLOAD_ERR_OK) {
            $imagePath = $this->handleImageUpload($imageFile) ?? $imagePath;
        }

        $slug = $existing['name'] === $data['name']
            ? $existing['slug']
            : $this->uniqueSlug($data['name'], $id);

        $newStock = (int) $data['stock'];
        $oldStock = (int) $existing['stock'];
        $costPrice = isset($data['cost_price']) && $data['cost_price'] !== ''
            ? (float) $data['cost_price']
            : (float) ($existing['cost_price'] ?? 0);

        Product::update($id, [
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'slug' => $slug,
            'sku' => strtoupper($data['sku']),
            'description' => $data['description'] ?? '',
            'price' => (float) $data['price'],
            'cost_price' => $costPrice,
            'stock' => $newStock,
            'image' => $imagePath,
            'is_featured' => !empty($data['is_featured']) ? 1 : 0,
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);

        if ($newStock !== $oldStock) {
            $diff = $newStock - $oldStock;
            StockMovement::create([
                'product_id' => $id,
                'user_id' => auth_user()['id'] ?? null,
                'type' => $diff > 0 ? 'adjustment_in' : 'adjustment_out',
                'quantity_change' => $diff,
                'quantity_before' => $oldStock,
                'quantity_after' => $newStock,
                'unit_cost' => $costPrice,
                'total_cost' => round(abs($diff) * $costPrice, 2),
                'reference' => 'EDIT-' . strtoupper($data['sku']),
                'notes' => 'Stock updated from product form',
            ]);
        }

        return true;
    }

    public function delete(int $id): bool
    {
        return Product::delete($id) > 0;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = slugify($name);
        $slug = $base;
        $counter = 1;

        while (true) {
            $existing = Product::findBySlug($slug);
            if (!$existing || ($ignoreId !== null && (int) $existing['id'] === $ignoreId)) {
                return $slug;
            }
            $slug = $base . '-' . $counter++;
        }
    }

    private function handleImageUpload(?array $file): ?string
    {
        if ($file === null || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $uploadDir = base_path('public/uploads/products');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        $fileName = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return null;
        }

        return 'uploads/products/' . $fileName;
    }
}
