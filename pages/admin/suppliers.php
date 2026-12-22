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
    <a href="<?= e(siteUrl('/admin/stock')) ?>" class="btn btn-sm btn-secondary"><?= elang('admin.suppliers.stock_link') ?> &rarr;</a>
</div>

<div class="admin-grid">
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
                            <td>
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

    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('admin.suppliers.add') ?></h3>
        </div>
        <form action="<?= e(siteUrl('/admin/suppliers')) ?>" method="POST" class="stack-form">
            <?= csrfInput() ?>
            <div class="form-group">
                <label for="sup_name"><?= elang('admin.suppliers.name') ?></label>
                <input id="sup_name" type="text" name="name" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="contact_name"><?= elang('admin.suppliers.contact_person') ?></label>
                    <input id="contact_name" type="text" name="contact_name">
                </div>
                <div class="form-group">
                    <label for="sup_phone"><?= elang('admin.suppliers.phone') ?></label>
                    <input id="sup_phone" type="text" name="phone">
                </div>
            </div>
            <div class="form-group">
                <label for="sup_email"><?= elang('admin.suppliers.email') ?></label>
                <input id="sup_email" type="email" name="email">
            </div>
            <div class="form-group">
                <label for="sup_address"><?= elang('admin.suppliers.address') ?></label>
                <textarea id="sup_address" name="address" rows="2"></textarea>
            </div>
            <div class="form-group">
                <label for="sup_notes"><?= elang('admin.suppliers.notes') ?></label>
                <textarea id="sup_notes" name="notes" rows="2"></textarea>
            </div>
            <button type="submit" class="btn"><?= elang('admin.suppliers.add') ?></button>
        </form>
    </section>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
