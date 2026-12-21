<?php
if (!Auth::requireAdmin()) {
    return;
}

if (request_method() === 'POST') {
    if (!verify_csrf_request()) {
        redirect_to('/admin/categories');
        return;
    }

    $action = $routeParams['catAction'] ?? 'store';
    $catId = isset($routeParams['catId']) ? (int) $routeParams['catId'] : 0;

    if ($action === 'delete') {
        try {
            Category::delete($catId);
            flash('success', __('msg.cat_deleted'));
        } catch (Exception $e) {
            flash('error', __('msg.cat_in_use'));
        }
        redirect_to('/admin/categories');
        return;
    }

    $name = post_value('name');
    $description = post_value('description');
    if (strlen($name) < 2) {
        flash('error', __('msg.cat_min'));
        redirect_to('/admin/categories');
        return;
    }

    if ($action === 'update') {
        Category::update($catId, [
            'name' => $name,
            'slug' => slugify($name),
            'description' => $description,
        ]);
        flash('success', __('msg.cat_updated'));
    } else {
        try {
            Category::create([
                'name' => $name,
                'slug' => slugify($name),
                'description' => $description,
            ]);
            flash('success', __('msg.cat_created'));
        } catch (Exception $e) {
            flash('error', __('msg.cat_exists'));
        }
    }

    redirect_to('/admin/categories');
    return;
}

$categories = Category::all();
$title = __('admin.categories.title');

require base_path('includes/admin_header.php');
?>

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

<?php require base_path('includes/admin_footer.php'); ?>
