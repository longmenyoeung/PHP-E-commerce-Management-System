<?php
if (!Auth::requireAdmin()) {
    return;
}

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo('/admin/categories');
        return;
    }

    $action = $pageParams['catAction'] ?? 'store';
    $catId = isset($pageParams['catId']) ? (int) $pageParams['catId'] : 0;

    if ($action === 'delete') {
        try {
            Category::delete($catId);
            setFlash('success', lang('msg.cat_deleted'));
        } catch (Exception $e) {
            setFlash('error', lang('msg.cat_in_use'));
        }
        redirectTo('/admin/categories');
        return;
    }

    $name = postParam('name');
    $description = postParam('description');
    if (strlen($name) < 2) {
        setFlash('error', lang('msg.cat_min'));
        redirectTo('/admin/categories');
        return;
    }

    if ($action === 'update') {
        Category::update($catId, [
            'name' => $name,
            'slug' => makeSlug($name),
            'description' => $description,
        ]);
        setFlash('success', lang('msg.cat_updated'));
    } else {
        try {
            Category::create([
                'name' => $name,
                'slug' => makeSlug($name),
                'description' => $description,
            ]);
            setFlash('success', lang('msg.cat_created'));
        } catch (Exception $e) {
            setFlash('error', lang('msg.cat_exists'));
        }
    }

    redirectTo('/admin/categories');
    return;
}

$categories = Category::all();
$title = lang('admin.categories.title');

require rootPath('includes/admin_header.php');
?>

<div class="admin-grid">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('admin.categories.existing') ?></h3>
            <span class="muted"><?= elang('admin.categories.total', ['count' => count($categories)]) ?></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('admin.categories.name') ?></th>
                    <th><?= elang('dash.products_label') ?></th>
                    <th><?= elang('admin.products.actions') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <form action="<?= e(siteUrl('/admin/categories/' . $category['id'] . '/update')) ?>" method="POST" class="inline-edit-form">
                                <?= csrfInput() ?>
                                <input type="text" name="name" value="<?= e($category['name']) ?>" required>
                                <input type="text" name="description" value="<?= e($category['description'] ?? '') ?>" placeholder="<?= elang('admin.categories.desc_placeholder') ?>">
                                <button type="submit" class="btn btn-sm btn-secondary"><?= elang('admin.categories.save') ?></button>
                            </form>
                        </td>
                        <td><?= (int) $category['product_count'] ?></td>
                        <td>
                            <form action="<?= e(siteUrl('/admin/categories/' . $category['id'] . '/delete')) ?>" method="POST" data-confirm="<?= elang('admin.categories.delete_confirm') ?>">
                                <?= csrfInput() ?>
                                <button type="submit" class="btn btn-sm btn-danger"><?= elang('admin.products.delete') ?></button>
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
            <h3 class="admin-card-title"><?= elang('admin.categories.add_new') ?></h3>
        </div>
        <form action="<?= e(siteUrl('/admin/categories')) ?>" method="POST" class="stack-form">
            <?= csrfInput() ?>
            <div class="form-group">
                <label for="name"><?= elang('admin.categories.cat_name') ?></label>
                <input id="name" type="text" name="name" required>
            </div>
            <div class="form-group">
                <label for="description"><?= elang('admin.products.description') ?></label>
                <textarea id="description" name="description" rows="3"></textarea>
            </div>
            <button type="submit" class="btn"><?= elang('admin.categories.create_btn') ?></button>
        </form>
    </section>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
