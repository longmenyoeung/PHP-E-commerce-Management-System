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

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.categories.existing') ?> &middot; <?= elang('admin.categories.total', ['count' => count($categories)]) ?></p>
    <button type="button" class="btn btn-sm" data-open-category-modal="create">+ <?= elang('admin.categories.add_new') ?></button>
</div>

<section class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= elang('admin.categories.name') ?></th>
                <th><?= elang('admin.categories.slug') ?></th>
                <th><?= elang('admin.products.description') ?></th>
                <th class="num-col"><?= elang('dash.products_label') ?></th>
                <th><?= elang('admin.products.actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $category): ?>
                <?php
                $catPayload = json_encode([
                    'id' => (int) $category['id'],
                    'name' => $category['name'],
                    'description' => (string) ($category['description'] ?? ''),
                    'update_url' => siteUrl('/admin/categories/' . $category['id'] . '/update'),
                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                <tr>
                    <td><strong><?= e($category['name']) ?></strong></td>
                    <td><code><?= e($category['slug']) ?></code></td>
                    <td class="muted"><?= e($category['description'] ?: '-') ?></td>
                    <td class="num-col"><strong><?= (int) $category['product_count'] ?></strong></td>
                    <td class="actions-cell">
                        <button type="button" class="btn btn-sm btn-secondary" data-open-category-modal="edit" data-category="<?= e($catPayload) ?>">
                            <?= elang('admin.products.edit') ?>
                        </button>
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

<div class="app-modal-backdrop" id="category-modal" hidden role="dialog" aria-modal="true" aria-labelledby="category-modal-title">
    <div class="app-modal">
        <div class="app-modal-header">
            <h3 id="category-modal-title"><?= elang('admin.categories.add_new') ?></h3>
            <button type="button" class="app-modal-close" data-modal-close aria-label="<?= elang('modal.close') ?>">&times;</button>
        </div>
        <div class="app-modal-body">
            <form id="category-modal-form" action="<?= e(siteUrl('/admin/categories')) ?>" data-store-url="<?= e(siteUrl('/admin/categories')) ?>" method="POST" class="stack-form">
                <?= csrfInput() ?>
                <div class="form-group">
                    <label for="cm-name"><?= elang('admin.categories.cat_name') ?></label>
                    <input id="cm-name" type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label for="cm-description"><?= elang('admin.products.description') ?></label>
                    <textarea id="cm-description" name="description" rows="3"></textarea>
                </div>
                <div class="app-modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close><?= elang('modal.cancel') ?></button>
                    <button type="submit" class="btn" id="category-modal-submit"><?= elang('admin.categories.create_btn') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
