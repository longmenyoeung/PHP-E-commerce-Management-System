<?php
$errors = flash('errors') ?? [];
$isEdit = !empty($product);
$action = $isEdit ? url('/admin/products/' . $product['id'] . '/update') : url('/admin/products');
?>

<div class="section-header">
    <a href="<?= e(url('/admin/products')) ?>" class="btn btn-secondary">&larr; <?= e__('admin.products.back') ?></a>
</div>

<form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="card stack-form">
    <?= csrf_field() ?>

    <div class="form-row">
        <div class="form-group">
            <label for="name"><?= e__('admin.products.name') ?></label>
            <input id="name" type="text" name="name" value="<?= old('name', $product['name'] ?? '') ?>" required>
            <?php if (!empty($errors['name'])): ?>
                <small class="field-error"><?= e($errors['name']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="category_id"><?= e__('admin.products.category') ?></label>
            <?php $selectedCategory = old('category_id', $product['category_id'] ?? ''); ?>
            <select id="category_id" name="category_id" required>
                <option value=""><?= e__('admin.products.select_cat') ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (string) $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['category_id'])): ?>
                <small class="field-error"><?= e($errors['category_id']) ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="sku"><?= e__('product.sku') ?></label>
            <input id="sku" type="text" name="sku" value="<?= old('sku', $product['sku'] ?? '') ?>" required>
            <?php if (!empty($errors['sku'])): ?>
                <small class="field-error"><?= e($errors['sku']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="price"><?= e__('admin.products.selling_price') ?></label>
            <input id="price" type="number" step="0.01" min="0" name="price" value="<?= old('price', $product['price'] ?? '0.00') ?>" required>
            <?php if (!empty($errors['price'])): ?>
                <small class="field-error"><?= e($errors['price']) ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="cost_price"><?= e__('admin.products.cost_price') ?></label>
            <input id="cost_price" type="number" step="0.01" min="0" name="cost_price" value="<?= old('cost_price', $product['cost_price'] ?? '0.00') ?>">
            <?php if (!empty($errors['cost_price'])): ?>
                <small class="field-error"><?= e($errors['cost_price']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="stock"><?= e__('admin.products.stock') ?></label>
            <input id="stock" type="number" min="0" name="stock" value="<?= old('stock', $product['stock'] ?? '0') ?>" required>
            <?php if (!empty($errors['stock'])): ?>
                <small class="field-error"><?= e($errors['stock']) ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-group">
        <label for="description"><?= e__('admin.products.description') ?></label>
        <textarea id="description" name="description" rows="4"><?= old('description', $product['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label for="image"><?= e__('admin.products.image_label') ?></label>
        <input id="image" type="file" name="image" accept="image/*">
        <?php if (!empty($errors['image'])): ?>
            <small class="field-error"><?= e($errors['image']) ?></small>
        <?php endif; ?>
        <?php if ($isEdit && !empty($product['image'])): ?>
            <div class="current-image">
                <img src="<?= e(upload_url($product['image'])) ?>" alt="Current product image">
            </div>
        <?php endif; ?>
    </div>

    <div class="checkbox-row">
        <label>
            <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
            <?= e__('admin.products.feature_home') ?>
        </label>
        <label>
            <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($product['is_active'])) ? 'checked' : '' ?>>
            <?= e__('admin.products.active_store') ?>
        </label>
    </div>

    <button type="submit" class="btn"><?= $isEdit ? e__('admin.products.update_btn') : e__('admin.products.create_btn') ?></button>
</form>
