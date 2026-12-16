<div class="admin-grid">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= e__('admin.categories.existing') ?></h3>
            <span class="muted"><?= e__('admin.categories.total', ['count' => count($categories)]) ?></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('admin.categories.name') ?></th>
                    <th><?= e__('dash.products_label') ?></th>
                    <th><?= e__('admin.products.actions') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <form action="<?= e(url('/admin/categories/' . $category['id'] . '/update')) ?>" method="POST" class="inline-edit-form">
                                <?= csrf_field() ?>
                                <input type="text" name="name" value="<?= e($category['name']) ?>" required>
                                <input type="text" name="description" value="<?= e($category['description'] ?? '') ?>" placeholder="<?= e__('admin.categories.desc_placeholder') ?>">
                                <button type="submit" class="btn btn-sm btn-secondary"><?= e__('admin.categories.save') ?></button>
                            </form>
                        </td>
                        <td><?= (int) $category['product_count'] ?></td>
                        <td>
                            <form action="<?= e(url('/admin/categories/' . $category['id'] . '/delete')) ?>" method="POST" data-confirm="<?= e__('admin.categories.delete_confirm') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-danger"><?= e__('admin.products.delete') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= e__('admin.categories.add_new') ?></h3>
        </div>
        <form action="<?= e(url('/admin/categories')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name"><?= e__('admin.categories.cat_name') ?></label>
                <input id="name" type="text" name="name" required>
            </div>
            <div class="form-group">
                <label for="description"><?= e__('admin.products.description') ?></label>
                <textarea id="description" name="description" rows="3"></textarea>
            </div>
            <button type="submit" class="btn"><?= e__('admin.categories.create_btn') ?></button>
        </form>
    </section>
</div>
