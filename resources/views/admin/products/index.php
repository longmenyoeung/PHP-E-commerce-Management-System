<div class="admin-toolbar">
    <p class="muted"><?= e__('admin.products.total', ['count' => count($products)]) ?></p>
    <a href="<?= e(url('/admin/products/create')) ?>" class="btn btn-sm"><?= e__('dash.add_product') ?></a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= e__('cart.product') ?></th>
                <th><?= e__('admin.products.category') ?></th>
                <th><?= e__('product.sku') ?></th>
                <th><?= e__('cart.price') ?></th>
                <th><?= e__('admin.products.stock') ?></th>
                <th><?= e__('orders.status') ?></th>
                <th><?= e__('admin.products.actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <div class="table-product">
                            <img src="<?= e(upload_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                            <strong><?= e($product['name']) ?></strong>
                        </div>
                    </td>
                    <td><?= e($product['category_name']) ?></td>
                    <td><code><?= e($product['sku']) ?></code></td>
                    <td><strong><?= e(money($product['price'])) ?></strong></td>
                    <td>
                        <?php if ((int) $product['stock'] <= 5): ?>
                            <span class="tag tag-warning"><?= (int) $product['stock'] ?></span>
                        <?php else: ?>
                            <?= (int) $product['stock'] ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int) $product['is_active'] === 1): ?>
                            <span class="tag tag-success"><?= e__('status.active') ?></span>
                        <?php else: ?>
                            <span class="tag tag-danger"><?= e__('status.hidden') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <a href="<?= e(url('/admin/products/' . $product['id'] . '/edit')) ?>" class="btn btn-sm btn-secondary"><?= e__('admin.products.edit') ?></a>
                        <form action="<?= e(url('/admin/products/' . $product['id'] . '/delete')) ?>" method="POST" data-confirm="<?= e__('admin.products.delete_confirm') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-danger"><?= e__('admin.products.delete') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
