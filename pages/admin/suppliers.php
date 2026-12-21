<?php
if (!Auth::requireAdmin()) {
    return;
}

if (request_method() === 'POST') {
    if (!verify_csrf_request()) {
        redirect_to('/admin/suppliers');
        return;
    }

    $action = $routeParams['supAction'] ?? 'store';
    $supId = isset($routeParams['supId']) ? (int) $routeParams['supId'] : 0;

    if ($action === 'delete') {
        Supplier::delete($supId);
        flash('success', __('msg.sup_deleted'));
        redirect_to('/admin/suppliers');
        return;
    }

    $name = post_value('name');
    if (strlen($name) < 2) {
        flash('error', __('msg.sup_name_min'));
        redirect_to('/admin/suppliers');
        return;
    }

    $payload = [
        'name' => $name,
        'contact_name' => post_value('contact_name'),
        'email' => post_value('email'),
        'phone' => post_value('phone'),
        'address' => post_value('address'),
        'notes' => post_value('notes'),
        'is_active' => $action === 'update' ? (!empty($_POST['is_active']) ? 1 : 0) : 1,
    ];

    if ($action === 'update') {
        if (!Supplier::find($supId)) {
            flash('error', __('msg.sup_not_found'));
        } else {
            Supplier::update($supId, $payload);
            flash('success', __('msg.sup_updated'));
        }
    } else {
        Supplier::create($payload);
        flash('success', __('msg.sup_added'));
    }

    redirect_to('/admin/suppliers');
    return;
}

$suppliers = Supplier::all();
$title = __('admin.suppliers');

require base_path('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= e__('admin.suppliers.total', ['count' => count($suppliers)]) ?></p>
    <a href="<?= e(url('/admin/stock')) ?>" class="btn btn-sm btn-secondary"><?= e__('admin.suppliers.stock_link') ?> &rarr;</a>
</div>

<div class="admin-grid">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= e__('admin.suppliers.list') ?></h3>
        </div>
        <?php if (empty($suppliers)): ?>
            <p class="muted"><?= e__('admin.suppliers.none') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= e__('admin.suppliers.supplier') ?></th>
                        <th><?= e__('admin.suppliers.contact') ?></th>
                        <th class="num-col"><?= e__('admin.suppliers.units_supplied') ?></th>
                        <th class="num-col"><?= e__('admin.suppliers.purchases') ?></th>
                        <th><?= e__('orders.status') ?></th>
                        <th><?= e__('admin.products.actions') ?></th>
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
                            <td class="num-col"><strong><?= e(money($sup['total_purchased'])) ?></strong></td>
                            <td>
                                <span class="tag <?= (int) $sup['is_active'] === 1 ? 'tag-success' : 'tag-danger' ?>">
                                    <?= (int) $sup['is_active'] === 1 ? e__('status.active') : e__('status.inactive') ?>
                                </span>
                            </td>
                            <td>
                                <form action="<?= e(url('/admin/suppliers/' . $sup['id'] . '/delete')) ?>" method="POST" data-confirm="<?= e__('admin.suppliers.delete_confirm') ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-danger"><?= e__('admin.products.delete') ?></button>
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
            <h3 class="admin-card-title"><?= e__('admin.suppliers.add') ?></h3>
        </div>
        <form action="<?= e(url('/admin/suppliers')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="sup_name"><?= e__('admin.suppliers.name') ?></label>
                <input id="sup_name" type="text" name="name" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="contact_name"><?= e__('admin.suppliers.contact_person') ?></label>
                    <input id="contact_name" type="text" name="contact_name">
                </div>
                <div class="form-group">
                    <label for="sup_phone"><?= e__('admin.suppliers.phone') ?></label>
                    <input id="sup_phone" type="text" name="phone">
                </div>
            </div>
            <div class="form-group">
                <label for="sup_email"><?= e__('admin.suppliers.email') ?></label>
                <input id="sup_email" type="email" name="email">
            </div>
            <div class="form-group">
                <label for="sup_address"><?= e__('admin.suppliers.address') ?></label>
                <textarea id="sup_address" name="address" rows="2"></textarea>
            </div>
            <div class="form-group">
                <label for="sup_notes"><?= e__('admin.suppliers.notes') ?></label>
                <textarea id="sup_notes" name="notes" rows="2"></textarea>
            </div>
            <button type="submit" class="btn"><?= e__('admin.suppliers.add') ?></button>
        </form>
    </section>
</div>

<?php require base_path('includes/admin_footer.php'); ?>
