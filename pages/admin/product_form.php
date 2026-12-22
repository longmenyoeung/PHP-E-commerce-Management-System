<?php
if (!Auth::requireAdmin()) {
    return;
}

$productId = isset($pageParams['productId']) ? (int) $pageParams['productId'] : null;

if (requestMethod() === 'POST') {
    $action = $pageParams['productAction'] ?? 'store';
    $fromModal = postParam('_from_modal') === '1';
    $redirectTarget = $fromModal
        ? '/admin/products'
        : ($action === 'update' ? "/admin/products/{$productId}/edit" : '/admin/products/create');

    if (!verifyCsrf()) {
        redirectTo($redirectTarget);
        return;
    }

    $data = [
        'name' => postParam('name'),
        'category_id' => postParam('category_id'),
        'sku' => postParam('sku'),
        'price' => postParam('price'),
        'cost_price' => postParam('cost_price'),
        'stock' => postParam('stock'),
        'description' => postParam('description'),
        'is_featured' => postParam('is_featured', ''),
        'is_active' => postParam('is_active', ''),
    ];
    if ($action !== 'update' && trim((string) $data['sku']) === '') {
        $data['sku'] = Product::generateSku((int) $data['category_id'], (string) $data['name']);
    }
    $imageFile = (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) ? $_FILES['image'] : null;
    $errors = Product::validate($data, $imageFile);

    if (!empty($errors)) {
        if ($fromModal) {
            setFlash('error', implode(' ', $errors));
        } else {
            saveOldInput($data);
            setFlash('errors', $errors);
        }
        redirectTo($redirectTarget);
        return;
    }

    try {
        if ($action === 'update' && $productId !== null) {
            Product::update($productId, $data, $imageFile);
            clearOldInput();
            setFlash('success', lang('msg.prod_updated'));
        } else {
            Product::create($data, $imageFile);
            clearOldInput();
            setFlash('success', lang('msg.prod_created'));
        }
        redirectTo('/admin/products');
        return;
    } catch (Exception $e) {
        if (!$fromModal) {
            saveOldInput($data);
        }
        setFlash('error', $action === 'update' ? lang('msg.prod_update_err') : lang('msg.prod_create_err'));
        redirectTo($redirectTarget);
        return;
    }
}

$product = null;
if ($productId !== null) {
    $product = Product::find($productId);
    if (!$product) {
        setFlash('error', lang('msg.prod_not_found'));
        redirectTo('/admin/products');
        return;
    }
}

$categories = Category::all();
$errors = getFlash('errors') ?? [];
$isEdit = !empty($product);
$action = $isEdit ? siteUrl('/admin/products/' . $product['id'] . '/update') : siteUrl('/admin/products');
$title = $isEdit ? lang('admin.products.edit_title') : lang('admin.products.add_title');

require rootPath('includes/admin_header.php');
?>

<div class="section-header">
    <a href="<?= e(siteUrl('/admin/products')) ?>" class="btn btn-secondary">&larr; <?= elang('admin.products.back') ?></a>
</div>

<form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="card stack-form">
    <?= csrfInput() ?>

    <div class="form-row">
        <div class="form-group">
            <label for="name"><?= elang('admin.products.name') ?></label>
            <input id="name" type="text" name="name" value="<?= oldInput('name', $product['name'] ?? '') ?>" required>
            <?php if (!empty($errors['name'])): ?>
                <small class="field-error"><?= e($errors['name']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="category_id"><?= elang('admin.products.category') ?></label>
            <?php $selectedCategory = oldInput('category_id', $product['category_id'] ?? ''); ?>
            <select id="category_id" name="category_id" required>
                <option value=""><?= elang('admin.products.select_cat') ?></option>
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
            <label for="sku"><?= elang('product.sku') ?></label>
            <div class="sku-input-wrap">
                <input id="sku" type="text" name="sku" value="<?= oldInput('sku', $product['sku'] ?? '') ?>" placeholder="<?= elang('admin.products.sku_placeholder') ?>" <?= $isEdit ? 'required' : '' ?>>
                <button type="button" class="sku-auto-btn" data-generate-sku data-sku-input="sku" data-cat-select="category_id" data-name-input="name"><?= elang('admin.products.sku_auto') ?></button>
            </div>
            <?php if (!empty($errors['sku'])): ?>
                <small class="field-error"><?= e($errors['sku']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="price"><?= elang('admin.products.selling_price') ?></label>
            <input id="price" type="number" step="0.01" min="0" name="price" value="<?= oldInput('price', $product['price'] ?? '0.00') ?>" required>
            <?php if (!empty($errors['price'])): ?>
                <small class="field-error"><?= e($errors['price']) ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="cost_price"><?= elang('admin.products.cost_price') ?></label>
            <input id="cost_price" type="number" step="0.01" min="0" name="cost_price" value="<?= oldInput('cost_price', $product['cost_price'] ?? '0.00') ?>">
            <?php if (!empty($errors['cost_price'])): ?>
                <small class="field-error"><?= e($errors['cost_price']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="stock"><?= elang('admin.products.stock') ?></label>
            <input id="stock" type="number" min="0" name="stock" value="<?= oldInput('stock', $product['stock'] ?? '0') ?>" required>
            <?php if (!empty($errors['stock'])): ?>
                <small class="field-error"><?= e($errors['stock']) ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-group">
        <label for="description"><?= elang('admin.products.description') ?></label>
        <textarea id="description" name="description" rows="4"><?= oldInput('description', $product['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label for="image"><?= elang('admin.products.image_label') ?></label>
        <input id="image" type="file" name="image" accept="image/*">
        <?php if (!empty($errors['image'])): ?>
            <small class="field-error"><?= e($errors['image']) ?></small>
        <?php endif; ?>
        <?php if ($isEdit && !empty($product['image'])): ?>
            <div class="current-image">
                <img src="<?= e(uploadUrl($product['image'])) ?>" alt="Current product image">
            </div>
        <?php endif; ?>
    </div>

    <div class="checkbox-row">
        <label>
            <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
            <?= elang('admin.products.feature_home') ?>
        </label>
        <label>
            <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($product['is_active'])) ? 'checked' : '' ?>>
            <?= elang('admin.products.active_store') ?>
        </label>
    </div>

    <button type="submit" class="btn"><?= $isEdit ? elang('admin.products.update_btn') : elang('admin.products.create_btn') ?></button>
</form>

<?php require rootPath('includes/admin_footer.php'); ?>
