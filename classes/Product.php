<?php

/**
 * Product Class
 *
 * Handles product queries, validation, image uploads, CRUD, and stock logging.
 */
class Product
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public static function all(array $filters = []): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE 1=1';
        $params = [];

        if (empty($filters['include_inactive'])) {
            $sql .= ' AND p.is_active = 1';
        }

        if (!empty($filters['category_id'])) {
            $sql .= ' AND p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= ' ORDER BY p.id DESC';

        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . (int) $filters['limit'];
        }

        return Database::fetchAll($sql, $params);
    }

    public static function featured(int $limit = 4): array
    {
        return Database::fetchAll(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE p.is_active = 1 AND p.is_featured = 1
                ORDER BY p.id DESC
                LIMIT ' . (int) $limit
        );
    }

    public static function related(int $categoryId, int $excludeProductId, int $limit = 4): array
    {
        $rows = self::all(['category_id' => $categoryId, 'limit' => $limit + 1]);
        $related = [];
        foreach ($rows as $row) {
            if ((int) $row['id'] !== $excludeProductId) {
                $related[] = $row;
            }
            if (count($related) >= $limit) {
                break;
            }
        }
        return $related;
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [$id]
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ?',
            [$slug]
        );
    }

    public static function validate(array $data, ?array $imageFile = null): array
    {
        $errors = [];

        if (empty($data['name']) || strlen($data['name']) < 2) {
            $errors['name'] = lang('msg.val_product_name');
        }
        if (empty($data['category_id']) || (int) $data['category_id'] <= 0) {
            $errors['category_id'] = lang('msg.val_product_cat');
        }
        if (empty($data['sku'])) {
            $errors['sku'] = lang('msg.val_product_sku');
        }
        if (!isset($data['price']) || !is_numeric($data['price']) || (float) $data['price'] < 0) {
            $errors['price'] = lang('msg.val_product_price');
        }
        if (isset($data['cost_price']) && $data['cost_price'] !== '' && (!is_numeric($data['cost_price']) || (float) $data['cost_price'] < 0)) {
            $errors['cost_price'] = lang('msg.val_product_cost');
        }
        if (!isset($data['stock']) || !is_numeric($data['stock']) || (int) $data['stock'] < 0) {
            $errors['stock'] = lang('msg.val_product_stock');
        }

        if ($imageFile !== null && $imageFile['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($imageFile['error'] !== UPLOAD_ERR_OK) {
                $errors['image'] = lang('msg.val_image_failed');
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($imageFile['tmp_name']);
                $imageInfo = @getimagesize($imageFile['tmp_name']);
                if (!isset(self::ALLOWED_IMAGE_MIMES[$mime]) || $imageInfo === false) {
                    $errors['image'] = lang('msg.val_image_type');
                } elseif ($imageFile['size'] > 3 * 1024 * 1024) {
                    $errors['image'] = lang('msg.val_image_size');
                }
            }
        }

        return $errors;
    }

    public static function create(array $data, ?array $imageFile = null): int
    {
        $imagePath = self::handleImageUpload($imageFile);
        $costPrice = isset($data['cost_price']) && $data['cost_price'] !== '' ? (float) $data['cost_price'] : 0.00;
        $initialStock = (int) $data['stock'];
        $sku = strtoupper($data['sku']);

        $productId = Database::insert(
            'INSERT INTO products (category_id, name, slug, sku, description, price, cost_price, stock, image, is_featured, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                (int) $data['category_id'],
                $data['name'],
                self::uniqueSlug($data['name']),
                $sku,
                $data['description'] ?? '',
                (float) $data['price'],
                $costPrice,
                $initialStock,
                $imagePath,
                !empty($data['is_featured']) ? 1 : 0,
                !empty($data['is_active']) ? 1 : 0,
            ]
        );

        if ($initialStock > 0) {
            StockMovement::create([
                'product_id' => $productId,
                'user_id' => currentUser()['id'] ?? null,
                'type' => 'adjustment_in',
                'quantity_change' => $initialStock,
                'quantity_before' => 0,
                'quantity_after' => $initialStock,
                'unit_cost' => $costPrice,
                'total_cost' => round($initialStock * $costPrice, 2),
                'reference' => 'INIT-' . $sku,
                'notes' => 'Initial stock on product creation',
            ]);
        }

        return $productId;
    }

    public static function update(int $id, array $data, ?array $imageFile = null): bool
    {
        $existing = self::find($id);
        if (!$existing) {
            return false;
        }

        $imagePath = $existing['image'];
        if ($imageFile !== null && $imageFile['error'] === UPLOAD_ERR_OK) {
            $imagePath = self::handleImageUpload($imageFile) ?? $imagePath;
        }

        $slug = $existing['name'] === $data['name']
            ? $existing['slug']
            : self::uniqueSlug($data['name'], $id);

        $newStock = (int) $data['stock'];
        $oldStock = (int) $existing['stock'];
        $costPrice = isset($data['cost_price']) && $data['cost_price'] !== ''
            ? (float) $data['cost_price']
            : (float) ($existing['cost_price'] ?? 0);
        $sku = strtoupper($data['sku']);

        Database::execute(
            'UPDATE products
             SET category_id = ?, name = ?, slug = ?, sku = ?, description = ?, price = ?, cost_price = ?, stock = ?, image = ?, is_featured = ?, is_active = ?
             WHERE id = ?',
            [
                (int) $data['category_id'],
                $data['name'],
                $slug,
                $sku,
                $data['description'] ?? '',
                (float) $data['price'],
                $costPrice,
                $newStock,
                $imagePath,
                !empty($data['is_featured']) ? 1 : 0,
                !empty($data['is_active']) ? 1 : 0,
                $id,
            ]
        );

        if ($newStock !== $oldStock) {
            $diff = $newStock - $oldStock;
            StockMovement::create([
                'product_id' => $id,
                'user_id' => currentUser()['id'] ?? null,
                'type' => $diff > 0 ? 'adjustment_in' : 'adjustment_out',
                'quantity_change' => $diff,
                'quantity_before' => $oldStock,
                'quantity_after' => $newStock,
                'unit_cost' => $costPrice,
                'total_cost' => round(abs($diff) * $costPrice, 2),
                'reference' => 'EDIT-' . $sku,
                'notes' => 'Stock updated from product form',
            ]);
        }

        return true;
    }

    public static function decrementStock(int $id, int $quantity): int
    {
        return Database::execute(
            'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
            [$quantity, $id, $quantity]
        );
    }

    public static function generateSku(int $categoryId = 0, string $name = ''): string
    {
        $prefix = 'PROD';
        if ($categoryId > 0) {
            $category = Category::find($categoryId);
            if ($category && !empty($category['name'])) {
                $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $category['name']));
                if (strlen($clean) >= 2) {
                    $prefix = substr($clean, 0, 4);
                }
            }
        } elseif ($name !== '') {
            $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $name));
            if (strlen($clean) >= 2) {
                $prefix = substr($clean, 0, 4);
            }
        }

        for ($i = 0; $i < 25; $i++) {
            $num = random_int(1000, 9999);
            $candidate = $prefix . '-' . $num;
            if (!Database::fetch('SELECT id FROM products WHERE sku = ?', [$candidate])) {
                return $candidate;
            }
        }

        return $prefix . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM products WHERE id = ?', [$id]);
    }

    public static function countAll(): int
    {
        $row = Database::fetch('SELECT COUNT(*) AS total FROM products');
        return (int) ($row['total'] ?? 0);
    }

    public static function lowStock(int $threshold = 10): array
    {
        return Database::fetchAll(
            'SELECT id, name, sku, stock FROM products WHERE stock <= ? ORDER BY stock ASC LIMIT 5',
            [$threshold]
        );
    }

    private static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = makeSlug($name);
        $slug = $base;
        $counter = 1;

        while (true) {
            $existing = self::findBySlug($slug);
            if (!$existing || ($ignoreId !== null && (int) $existing['id'] === $ignoreId)) {
                return $slug;
            }
            $slug = $base . '-' . $counter++;
        }
    }

    private static function handleImageUpload(?array $file): ?string
    {
        if ($file === null || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_IMAGE_MIMES[$mime]) || @getimagesize($file['tmp_name']) === false) {
            return null;
        }

        $uploadDir = rootPath('public/uploads/products');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = self::ALLOWED_IMAGE_MIMES[$mime];
        $fileName = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return null;
        }

        return 'uploads/products/' . $fileName;
    }
}
