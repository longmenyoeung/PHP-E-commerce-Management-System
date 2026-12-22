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
$title = lang('admin.products.title');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.products.total', ['count' => count($products)]) ?></p>
    <a href="<?= e(siteUrl('/admin/products/create')) ?>" class="btn btn-sm"><?= elang('dash.add_product') ?></a>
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
                        <a href="<?= e(siteUrl('/admin/products/' . $product['id'] . '/edit')) ?>" class="btn btn-sm btn-secondary"><?= elang('admin.products.edit') ?></a>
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

<?php require rootPath('includes/admin_footer.php'); ?>
