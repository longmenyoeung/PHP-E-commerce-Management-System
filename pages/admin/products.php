<?php
if (!Auth::requireAdmin()) {
    return;
}

if (requestMethod() === 'POST' && isset($pageParams['deleteId'])) {
    if (!verifyCsrf()) {
        redirectTo('/admin/products');
        return;
    }

    try {
        Product::delete((int) $pageParams['deleteId']);
        setFlash('success', lang('msg.prod_deleted'));
    } catch (Exception $e) {
        setFlash('error', lang('msg.prod_delete_err'));
    }

    redirectTo('/admin/products');
    return;
}

$products = Product::all(['include_inactive' => true]);
$categories = Category::all();
$title = lang('admin.products.title');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.products.total', ['count' => count($products)]) ?></p>
    <button type="button" class="btn btn-sm" data-open-product-modal="create"><?= elang('dash.add_product') ?></button>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= elang('cart.product') ?></th>
                <th><?= elang('admin.products.category') ?></th>
                <th><?= elang('product.sku') ?></th>
                <th><?= elang('cart.price') ?></th>
                <th><?= elang('admin.products.stock') ?></th>
                <th><?= elang('orders.status') ?></th>
                <th><?= elang('admin.products.actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <?php
                $productPayload = json_encode([
                    'id' => (int) $product['id'],
                    'name' => $product['name'],
                    'category_id' => (int) $product['category_id'],
                    'sku' => $product['sku'],
                    'price' => number_format((float) $product['price'], 2, '.', ''),
                    'cost_price' => number_format((float) ($product['cost_price'] ?? 0), 2, '.', ''),
                    'stock' => (int) $product['stock'],
                    'description' => (string) ($product['description'] ?? ''),
                    'is_featured' => (int) $product['is_featured'],
                    'is_active' => (int) $product['is_active'],
                    'image_url' => uploadUrl($product['image']),
                    'update_url' => siteUrl('/admin/products/' . $product['id'] . '/update'),
                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                <tr>
                    <td>
                        <div class="table-product">
                            <img src="<?= e(uploadUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                            <strong><?= e($product['name']) ?></strong>
                        </div>
                    </td>
                    <td><?= e($product['category_name']) ?></td>
                    <td><code><?= e($product['sku']) ?></code></td>
                    <td><strong><?= e(formatMoney($product['price'])) ?></strong></td>
                    <td>
                        <?php if ((int) $product['stock'] <= 5): ?>
                            <span class="tag tag-warning"><?= (int) $product['stock'] ?></span>
                        <?php else: ?>
                            <?= (int) $product['stock'] ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int) $product['is_active'] === 1): ?>
                            <span class="tag tag-success"><?= elang('status.active') ?></span>
                        <?php else: ?>
                            <span class="tag tag-danger"><?= elang('status.hidden') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <button type="button" class="btn btn-sm btn-secondary" data-open-product-modal="edit" data-product="<?= e($productPayload) ?>">
                            <?= elang('admin.products.edit') ?>
                        </button>
                        <form action="<?= e(siteUrl('/admin/products/' . $product['id'] . '/delete')) ?>" method="POST" data-confirm="<?= elang('admin.products.delete_confirm') ?>">
                            <?= csrfInput() ?>
                            <button type="submit" class="btn btn-sm btn-danger"><?= elang('admin.products.delete') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="app-modal-backdrop" id="product-modal" hidden role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
    <div class="app-modal app-modal--lg">
        <div class="app-modal-header">
            <h3 id="product-modal-title"><?= elang('admin.products.add_title') ?></h3>
            <button type="button" class="app-modal-close" data-modal-close aria-label="<?= elang('modal.close') ?>">&times;</button>
        </div>
        <div class="app-modal-body">
            <form id="product-modal-form" action="<?= e(siteUrl('/admin/products')) ?>" data-store-url="<?= e(siteUrl('/admin/products')) ?>" method="POST" enctype="multipart/form-data" class="stack-form">
                <?= csrfInput() ?>
                <input type="hidden" name="_from_modal" value="1">

                <div class="form-row">
                    <div class="form-group">
                        <label for="pm-name"><?= elang('admin.products.name') ?></label>
                        <input id="pm-name" type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="pm-category"><?= elang('admin.products.category') ?></label>
                        <select id="pm-category" name="category_id" required>
                            <option value=""><?= elang('admin.products.select_cat') ?></option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="pm-sku"><?= elang('product.sku') ?></label>
                        <div class="sku-input-wrap">
                            <input id="pm-sku" type="text" name="sku" placeholder="<?= elang('admin.products.sku_placeholder') ?>">
                            <button type="button" class="sku-auto-btn" data-generate-sku data-sku-input="pm-sku" data-cat-select="pm-category" data-name-input="pm-name"><?= elang('admin.products.sku_auto') ?></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="pm-price"><?= elang('admin.products.selling_price') ?></label>
                        <input id="pm-price" type="number" step="0.01" min="0" name="price" value="0.00" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="pm-cost"><?= elang('admin.products.cost_price') ?></label>
                        <input id="pm-cost" type="number" step="0.01" min="0" name="cost_price" value="0.00">
                    </div>
                    <div class="form-group">
                        <label for="pm-stock"><?= elang('admin.products.stock') ?></label>
                        <input id="pm-stock" type="number" min="0" name="stock" value="0" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="pm-description"><?= elang('admin.products.description') ?></label>
                    <textarea id="pm-description" name="description" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label for="pm-image"><?= elang('admin.products.image_label') ?></label>
                    <input id="pm-image" type="file" name="image" accept="image/*">
                    <div class="app-modal-preview" id="pm-image-preview-wrap" hidden>
                        <img id="pm-image-preview" src="" alt="Product preview">
                        <small class="muted"><?= elang('admin.products.image_label') ?></small>
                    </div>
                </div>

                <div class="checkbox-row">
                    <label>
                        <input id="pm-featured" type="checkbox" name="is_featured" value="1">
                        <?= elang('admin.products.feature_home') ?>
                    </label>
                    <label>
                        <input id="pm-active" type="checkbox" name="is_active" value="1" checked>
                        <?= elang('admin.products.active_store') ?>
                    </label>
                </div>

                <div class="app-modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close><?= elang('modal.cancel') ?></button>
                    <button type="submit" class="btn" id="product-modal-submit"><?= elang('admin.products.create_btn') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
