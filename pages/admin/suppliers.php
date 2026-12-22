<?php
if (!Auth::requireAdmin()) {
    return;
}

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo('/admin/suppliers');
        return;
    }

    $action = $pageParams['supAction'] ?? 'store';
    $supId = isset($pageParams['supId']) ? (int) $pageParams['supId'] : 0;

    if ($action === 'delete') {
        Supplier::delete($supId);
        setFlash('success', lang('msg.sup_deleted'));
        redirectTo('/admin/suppliers');
        return;
    }

    $name = postParam('name');
    if (strlen($name) < 2) {
        setFlash('error', lang('msg.sup_name_min'));
        redirectTo('/admin/suppliers');
        return;
    }

    $payload = [
        'name' => $name,
        'contact_name' => postParam('contact_name'),
        'email' => postParam('email'),
        'phone' => postParam('phone'),
        'address' => postParam('address'),
        'notes' => postParam('notes'),
        'is_active' => $action === 'update' ? (!empty($_POST['is_active']) ? 1 : 0) : 1,
    ];

    if ($action === 'update') {
        if (!Supplier::find($supId)) {
            setFlash('error', lang('msg.sup_not_found'));
        } else {
            Supplier::update($supId, $payload);
            setFlash('success', lang('msg.sup_updated'));
        }
    } else {
        Supplier::create($payload);
        setFlash('success', lang('msg.sup_added'));
    }

    redirectTo('/admin/suppliers');
    return;
}

$suppliers = Supplier::all();
$title = lang('admin.suppliers');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.suppliers.total', ['count' => count($suppliers)]) ?></p>
    <div class="actions-cell">
        <a href="<?= e(siteUrl('/admin/stock')) ?>" class="btn btn-sm btn-secondary"><?= elang('admin.suppliers.stock_link') ?> &rarr;</a>
        <button type="button" class="btn btn-sm" data-open-supplier-modal="create">+ <?= elang('admin.suppliers.add') ?></button>
    </div>
</div>

<section class="card">
    <div class="section-header">
        <h3 class="admin-card-title"><?= elang('admin.suppliers.list') ?></h3>
    </div>
    <?php if (empty($suppliers)): ?>
        <p class="muted"><?= elang('admin.suppliers.none') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('admin.suppliers.supplier') ?></th>
                    <th><?= elang('admin.suppliers.contact') ?></th>
                    <th class="num-col"><?= elang('admin.suppliers.units_supplied') ?></th>
                    <th class="num-col"><?= elang('admin.suppliers.purchases') ?></th>
                    <th><?= elang('orders.status') ?></th>
                    <th><?= elang('admin.products.actions') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($suppliers as $sup): ?>
                    <?php
                    $supPayload = json_encode([
                        'id' => (int) $sup['id'],
                        'name' => $sup['name'],
                        'contact_name' => (string) ($sup['contact_name'] ?? ''),
                        'email' => (string) ($sup['email'] ?? ''),
                        'phone' => (string) ($sup['phone'] ?? ''),
                        'address' => (string) ($sup['address'] ?? ''),
                        'notes' => (string) ($sup['notes'] ?? ''),
                        'is_active' => (int) $sup['is_active'],
                        'update_url' => siteUrl('/admin/suppliers/' . $sup['id'] . '/update'),
                    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($sup['name']) ?></strong>
                            <?php if (!empty($sup['address'])): ?>
                                <br><small class="muted"><?= e($sup['address']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= e($sup['contact_name'] ?: '-') ?><br>
                            <small class="muted"><?= e($sup['phone'] ?: '') ?> <?= e($sup['email'] ?: '') ?></small>
                        </td>
                        <td class="num-col"><?= (int) $sup['units_supplied'] ?></td>
                        <td class="num-col"><strong><?= e(formatMoney($sup['total_purchased'])) ?></strong></td>
                        <td>
                            <span class="tag <?= (int) $sup['is_active'] === 1 ? 'tag-success' : 'tag-danger' ?>">
                                <?= (int) $sup['is_active'] === 1 ? elang('status.active') : elang('status.inactive') ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <button type="button" class="btn btn-sm btn-secondary" data-open-supplier-modal="edit" data-supplier="<?= e($supPayload) ?>">
                                <?= elang('admin.products.edit') ?>
                            </button>
                            <form action="<?= e(siteUrl('/admin/suppliers/' . $sup['id'] . '/delete')) ?>" method="POST" data-confirm="<?= elang('admin.suppliers.delete_confirm') ?>">
                                <?= csrfInput() ?>
                                <button type="submit" class="btn btn-sm btn-danger"><?= elang('admin.products.delete') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="app-modal-backdrop" id="supplier-modal" hidden role="dialog" aria-modal="true" aria-labelledby="supplier-modal-title">
    <div class="app-modal">
        <div class="app-modal-header">
            <h3 id="supplier-modal-title"><?= elang('admin.suppliers.add') ?></h3>
            <button type="button" class="app-modal-close" data-modal-close aria-label="<?= elang('modal.close') ?>">&times;</button>
        </div>
        <div class="app-modal-body">
            <form id="supplier-modal-form" action="<?= e(siteUrl('/admin/suppliers')) ?>" data-store-url="<?= e(siteUrl('/admin/suppliers')) ?>" method="POST" class="stack-form">
                <?= csrfInput() ?>
                <div class="form-group">
                    <label for="supm-name"><?= elang('admin.suppliers.name') ?></label>
                    <input id="supm-name" type="text" name="name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="supm-contact"><?= elang('admin.suppliers.contact_person') ?></label>
                        <input id="supm-contact" type="text" name="contact_name">
                    </div>
                    <div class="form-group">
                        <label for="supm-phone"><?= elang('admin.suppliers.phone') ?></label>
                        <input id="supm-phone" type="text" name="phone">
                    </div>
                </div>
                <div class="form-group">
                    <label for="supm-email"><?= elang('admin.suppliers.email') ?></label>
                    <input id="supm-email" type="email" name="email">
                </div>
                <div class="form-group">
                    <label for="supm-address"><?= elang('admin.suppliers.address') ?></label>
                    <textarea id="supm-address" name="address" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label for="supm-notes"><?= elang('admin.suppliers.notes') ?></label>
                    <textarea id="supm-notes" name="notes" rows="2"></textarea>
                </div>
                <div class="checkbox-row" id="sm-active-wrap" hidden>
                    <label>
                        <input id="supm-active" type="checkbox" name="is_active" value="1" checked>
                        <?= elang('status.active') ?>
                    </label>
                </div>
                <div class="app-modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close><?= elang('modal.cancel') ?></button>
                    <button type="submit" class="btn" id="supplier-modal-submit"><?= elang('admin.suppliers.add') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
