<?php
if (!Auth::requireAdmin()) {
    return;
}

if (request_method() === 'POST') {
    if (!verify_csrf_request()) {
        redirect_to('/admin/stock');
        return;
    }

    $result = StockMovement::recordManual($_POST, auth_user()['id'] ?? null);
    flash($result['ok'] ? 'success' : 'error', $result['message']);
    redirect_to('/admin/stock');
    return;
}

$filters = [
    'type' => (string) get_value('type', 'all'),
    'product_id' => (string) get_value('product_id', ''),
    'supplier_id' => (string) get_value('supplier_id', ''),
    'from' => (string) get_value('from', ''),
    'to' => (string) get_value('to', ''),
];

$movements = StockMovement::all($filters);
$summary = StockMovement::summary($filters);
$products = Product::all(['include_inactive' => true]);
$suppliers = Supplier::active();
$manualTypes = [
    'purchase' => __('stock.type_purchase'),
    'adjustment_in' => __('stock.type_adjustment_in'),
    'adjustment_out' => __('stock.type_adjustment_out'),
    'return_in' => __('stock.type_return_in'),
];
$typeClasses = [
    'purchase' => 'tag-success',
    'sale' => 'tag-info',
    'adjustment_in' => 'tag-success',
    'adjustment_out' => 'tag-danger',
    'return_in' => 'tag-warning',
];
$title = __('admin.stock');

require base_path('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= e__('admin.stock.subtitle') ?></p>
    <a href="<?= e(url('/admin/suppliers')) ?>" class="btn btn-sm btn-secondary"><?= e__('admin.stock.manage_suppliers') ?> &rarr;</a>
</div>

<div class="stats-grid">
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('admin.stock.movements_logged') ?></span>
            <h2><?= (int) $summary['movement_count'] ?></h2>
            <span class="stat-sub"><?= e__('admin.stock.filtered_records') ?></span>
        </div>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('admin.stock.units_in') ?></span>
            <h2>+<?= (int) $summary['units_in'] ?></h2>
            <span class="stat-sub"><?= e__('admin.stock.units_in_sub') ?></span>
        </div>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('admin.stock.units_out') ?></span>
            <h2>-<?= (int) $summary['units_out'] ?></h2>
            <span class="stat-sub"><?= e__('admin.stock.units_out_sub') ?></span>
        </div>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('admin.stock.purchase_value') ?></span>
            <h2><?= e(money($summary['purchase_cost'])) ?></h2>
            <span class="stat-sub"><?= e__('admin.stock.purchase_sub') ?></span>
        </div>
    </div>
</div>

<section class="card income-filter-card">
    <h3 class="admin-card-title"><?= e__('admin.stock.record_title') ?></h3>
    <form action="<?= e(url('/admin/stock')) ?>" method="POST" class="income-filter-form">
        <?= csrf_field() ?>
        <div class="income-filter-field">
            <label for="sm_product"><?= e__('cart.product') ?></label>
            <select id="sm_product" name="product_id" required>
                <option value=""><?= e__('admin.stock.select_product') ?></option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>">
                        <?= e($p['name']) ?> (<?= e__('admin.products.stock') ?>: <?= (int) $p['stock'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="sm_type"><?= e__('admin.stock.movement_type') ?></label>
            <select id="sm_type" name="type" required>
                <?php foreach ($manualTypes as $tKey => $tLabel): ?>
                    <option value="<?= e($tKey) ?>"><?= e($tLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="sm_supplier"><?= e__('admin.stock.supplier_opt') ?></label>
            <select id="sm_supplier" name="supplier_id">
                <option value=""><?= e__('admin.stock.none') ?></option>
                <?php foreach ($suppliers as $sup): ?>
                    <option value="<?= (int) $sup['id'] ?>"><?= e($sup['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="sm_qty"><?= e__('cart.quantity') ?></label>
            <input id="sm_qty" type="number" name="quantity" min="1" value="1" required>
        </div>
        <div class="income-filter-field">
            <label for="sm_cost"><?= e__('admin.stock.unit_cost') ?></label>
            <input id="sm_cost" type="number" name="unit_cost" step="0.01" min="0" placeholder="<?= e__('admin.stock.auto_blank') ?>">
        </div>
        <div class="income-filter-field">
            <label for="sm_ref"><?= e__('admin.stock.reference') ?></label>
            <input id="sm_ref" type="text" name="reference" placeholder="PO-2026-04">
        </div>
        <div class="income-filter-field">
            <label for="sm_notes"><?= e__('admin.suppliers.notes') ?></label>
            <input id="sm_notes" type="text" name="notes" placeholder="">
        </div>
        <div class="income-filter-actions">
            <button type="submit" class="btn btn-sm"><?= e__('admin.stock.record_btn') ?></button>
        </div>
    </form>
</section>

<section class="card income-filter-card">
    <form action="<?= e(url('/admin/stock')) ?>" method="GET" class="income-filter-form">
        <div class="income-filter-field">
            <label for="f_type"><?= e__('admin.stock.filter_type') ?></label>
            <select id="f_type" name="type">
                <option value="all"><?= e__('admin.stock.all_types') ?></option>
                <?php foreach (array_keys($typeClasses) as $k): ?>
                    <option value="<?= e($k) ?>" <?= $filters['type'] === $k ? 'selected' : '' ?>><?= e(translate_status($k)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="f_product"><?= e__('cart.product') ?></label>
            <select id="f_product" name="product_id">
                <option value=""><?= e__('admin.stock.all_products') ?></option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= $filters['product_id'] === (string) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="f_supplier"><?= e__('admin.suppliers.supplier') ?></label>
            <select id="f_supplier" name="supplier_id">
                <option value=""><?= e__('admin.stock.all_suppliers') ?></option>
                <?php foreach ($suppliers as $sup): ?>
                    <option value="<?= (int) $sup['id'] ?>" <?= $filters['supplier_id'] === (string) $sup['id'] ? 'selected' : '' ?>>
                        <?= e($sup['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="f_from"><?= e__('admin.stock.from') ?></label>
            <input id="f_from" type="date" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="f_to"><?= e__('admin.stock.to') ?></label>
            <input id="f_to" type="date" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="income-filter-actions">
            <button type="submit" class="btn btn-sm"><?= e__('admin.stock.filter_btn') ?></button>
            <a href="<?= e(url('/admin/stock')) ?>" class="btn btn-sm btn-secondary"><?= e__('income.reset') ?></a>
        </div>
    </form>
</section>

<section class="card">
    <div class="section-header">
        <h3 class="admin-card-title"><?= e__('admin.stock.history') ?></h3>
        <span class="muted"><?= e__('admin.stock.entries', ['count' => count($movements)]) ?></span>
    </div>
    <?php if (empty($movements)): ?>
        <p class="muted"><?= e__('admin.stock.no_entries') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('orders.date') ?></th>
                    <th><?= e__('cart.product') ?></th>
                    <th><?= e__('admin.stock.type') ?></th>
                    <th><?= e__('admin.stock.supplier_ref') ?></th>
                    <th class="num-col"><?= e__('admin.stock.change') ?></th>
                    <th class="num-col"><?= e__('admin.stock.before_after') ?></th>
                    <th class="num-col"><?= e__('admin.stock.unit_cost') ?></th>
                    <th class="num-col"><?= e__('admin.stock.total_cost') ?></th>
                    <th><?= e__('admin.suppliers.notes') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($movements as $m): ?>
                    <?php $cls = $typeClasses[$m['type']] ?? ''; ?>
                    <tr>
                        <td><?= e($m['created_at']) ?></td>
                        <td>
                            <strong><?= e($m['product_name']) ?></strong><br>
                            <small class="muted"><code><?= e($m['product_sku']) ?></code></small>
                        </td>
                        <td><span class="tag <?= e($cls) ?>"><?= e(translate_status($m['type'])) ?></span></td>
                        <td>
                            <?= e($m['supplier_name'] ?: '-') ?>
                            <?php if (!empty($m['reference'])): ?>
                                <br><small class="muted"><code><?= e($m['reference']) ?></code></small>
                            <?php endif; ?>
                        </td>
                        <td class="num-col">
                            <strong><?= (int) $m['quantity_change'] > 0 ? '+' . (int) $m['quantity_change'] : (int) $m['quantity_change'] ?></strong>
                        </td>
                        <td class="num-col"><?= (int) $m['quantity_before'] ?> &rarr; <strong><?= (int) $m['quantity_after'] ?></strong></td>
                        <td class="num-col"><?= e(money($m['unit_cost'])) ?></td>
                        <td class="num-col"><strong><?= e(money($m['total_cost'])) ?></strong></td>
                        <td><small class="muted"><?= e($m['notes'] ?: '-') ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require base_path('includes/admin_footer.php'); ?>
