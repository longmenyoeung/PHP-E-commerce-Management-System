<?php

namespace App\Validators;

/**
 * ProductValidator
 *
 * Validates admin product create/update forms and uploaded images.
 */
class ProductValidator
{
    public static function validate(array $data, ?array $imageFile = null): array
    {
        $errors = [];

        if (empty($data['name']) || strlen($data['name']) < 2) {
            $errors['name'] = __('msg.val_product_name');
        }

        if (empty($data['category_id']) || (int) $data['category_id'] <= 0) {
            $errors['category_id'] = __('msg.val_product_cat');
        }

        if (empty($data['sku'])) {
            $errors['sku'] = __('msg.val_product_sku');
        }

        if (!isset($data['price']) || !is_numeric($data['price']) || (float) $data['price'] < 0) {
            $errors['price'] = __('msg.val_product_price');
        }

        if (isset($data['cost_price']) && $data['cost_price'] !== '' && (!is_numeric($data['cost_price']) || (float) $data['cost_price'] < 0)) {
            $errors['cost_price'] = __('msg.val_product_cost');
        }

        if (!isset($data['stock']) || !is_numeric($data['stock']) || (int) $data['stock'] < 0) {
            $errors['stock'] = __('msg.val_product_stock');
        }

        if ($imageFile !== null && $imageFile['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($imageFile['error'] !== UPLOAD_ERR_OK) {
                $errors['image'] = __('msg.val_image_failed');
            } else {
                $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'];
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($imageFile['tmp_name']);

                if (!in_array($mime, $allowedMime, true)) {
                    $errors['image'] = __('msg.val_image_type');
                } elseif ($imageFile['size'] > 3 * 1024 * 1024) {
                    $errors['image'] = __('msg.val_image_size');
                }
            }
        }

        return $errors;
    }
}
