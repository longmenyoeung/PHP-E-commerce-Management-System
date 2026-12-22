<?php
if (!Auth::requireAdmin()) {
    return;
}

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo('/admin/stock');
        return;
    }

    $result = StockMovement::recordManual($_POST, currentUser()['id'] ?? null);
    setFlash($result['ok'] ? 'success' : 'error', $result['message']);
    redirectTo('/admin/stock');
    return;
}

$filters = [
    'type' => (string) getParam('type', 'all'),
    'product_id' => (string) getParam('product_id', ''),
    'supplier_id' => (string) getParam('supplier_id', ''),
    'from' => (string) getParam('from', ''),
    'to' => (string) getParam('to', ''),
];

$movements = StockMovement::all($filters);
$summary = StockMovement::summary($filters);
$products = Product::all(['include_inactive' => true]);
$suppliers = Supplier::active();
$manualTypes = [
    'purchase' => lang('stock.type_purchase'),
    'adjustment_in' => lang('stock.type_adjustment_in'),
    'adjustment_out' => lang('stock.type_adjustment_out'),
    'return_in' => lang('stock.type_return_in'),
];
$typeClasses = [
    'purchase' => 'tag-success',
    'sale' => 'tag-info',
    'adjustment_in' => 'tag-success',
    'adjustment_out' => 'tag-danger',
    'return_in' => 'tag-warning',
];
$title = lang('admin.stock');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.stock.subtitle') ?></p>
    <div class="actions-cell">
        <a href="<?= e(siteUrl('/admin/suppliers')) ?>" class="btn btn-sm btn-secondary"><?= elang('admin.stock.manage_suppliers') ?> &rarr;</a>
        <button type="button" class="btn btn-sm" data-open-modal="stock-modal">+ <?= elang('admin.stock.record_btn') ?></button>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('admin.stock.movements_logged') ?></span>
            <h2><?= (int) $summary['movement_count'] ?></h2>
            <span class="stat-sub"><?= elang('admin.stock.filtered_records') ?></span>
        </div>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('admin.stock.units_in') ?></span>
            <h2>+<?= (int) $summary['units_in'] ?></h2>
            <span class="stat-sub"><?= elang('admin.stock.units_in_sub') ?></span>
        </div>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('admin.stock.units_out') ?></span>
            <h2>-<?= (int) $summary['units_out'] ?></h2>
            <span class="stat-sub"><?= elang('admin.stock.units_out_sub') ?></span>
        </div>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('admin.stock.purchase_value') ?></span>
            <h2><?= e(formatMoney($summary['purchase_cost'])) ?></h2>
            <span class="stat-sub"><?= elang('admin.stock.purchase_sub') ?></span>
        </div>
    </div>
</div>

<section class="card income-filter-card">
    <form action="<?= e(siteUrl('/admin/stock')) ?>" method="GET" class="income-filter-form">
        <div class="income-filter-field">
            <label for="f_type"><?= elang('admin.stock.filter_type') ?></label>
            <select id="f_type" name="type">
                <option value="all"><?= elang('admin.stock.all_types') ?></option>
                <?php foreach (array_keys($typeClasses) as $k): ?>
                    <option value="<?= e($k) ?>" <?= $filters['type'] === $k ? 'selected' : '' ?>><?= e(statusText($k)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="f_product"><?= elang('cart.product') ?></label>
            <select id="f_product" name="product_id">
                <option value=""><?= elang('admin.stock.all_products') ?></option>
                <?php foreach ($products as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= $filters['product_id'] === (string) $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="f_supplier"><?= elang('admin.suppliers.supplier') ?></label>
            <select id="f_supplier" name="supplier_id">
                <option value=""><?= elang('admin.stock.all_suppliers') ?></option>
                <?php foreach ($suppliers as $sup): ?>
                    <option value="<?= (int) $sup['id'] ?>" <?= $filters['supplier_id'] === (string) $sup['id'] ? 'selected' : '' ?>>
                        <?= e($sup['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="f_from"><?= elang('admin.stock.from') ?></label>
            <input id="f_from" type="date" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="f_to"><?= elang('admin.stock.to') ?></label>
            <input id="f_to" type="date" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="income-filter-actions">
            <button type="submit" class="btn btn-sm"><?= elang('admin.stock.filter_btn') ?></button>
            <a href="<?= e(siteUrl('/admin/stock')) ?>" class="btn btn-sm btn-secondary"><?= elang('income.reset') ?></a>
        </div>
    </form>
</section>

<section class="card">
    <div class="section-header">
        <h3 class="admin-card-title"><?= elang('admin.stock.history') ?></h3>
        <span class="muted"><?= elang('admin.stock.entries', ['count' => count($movements)]) ?></span>
    </div>
    <?php if (empty($movements)): ?>
        <p class="muted"><?= elang('admin.stock.no_entries') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('orders.date') ?></th>
                    <th><?= elang('cart.product') ?></th>
                    <th><?= elang('admin.stock.type') ?></th>
                    <th><?= elang('admin.stock.supplier_ref') ?></th>
                    <th class="num-col"><?= elang('admin.stock.change') ?></th>
                    <th class="num-col"><?= elang('admin.stock.before_after') ?></th>
                    <th class="num-col"><?= elang('admin.stock.unit_cost') ?></th>
                    <th class="num-col"><?= elang('admin.stock.total_cost') ?></th>
                    <th><?= elang('admin.suppliers.notes') ?></th>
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
                        <td><span class="tag <?= e($cls) ?>"><?= e(statusText($m['type'])) ?></span></td>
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
                        <td class="num-col"><?= e(formatMoney($m['unit_cost'])) ?></td>
                        <td class="num-col"><strong><?= e(formatMoney($m['total_cost'])) ?></strong></td>
                        <td><small class="muted"><?= e($m['notes'] ?: '-') ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="app-modal-backdrop" id="stock-modal" hidden role="dialog" aria-modal="true" aria-labelledby="stock-modal-title">
    <div class="app-modal">
        <div class="app-modal-header">
            <h3 id="stock-modal-title"><?= elang('admin.stock.record_title') ?></h3>
            <button type="button" class="app-modal-close" data-modal-close aria-label="<?= elang('modal.close') ?>">&times;</button>
        </div>
        <div class="app-modal-body">
            <form action="<?= e(siteUrl('/admin/stock')) ?>" method="POST" class="stack-form">
                <?= csrfInput() ?>
                <div class="form-group">
                    <label for="sm_product"><?= elang('cart.product') ?></label>
                    <select id="sm_product" name="product_id" required>
                        <option value=""><?= elang('admin.stock.select_product') ?></option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= e($p['name']) ?> (<?= elang('admin.products.stock') ?>: <?= (int) $p['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sm_type"><?= elang('admin.stock.movement_type') ?></label>
                        <select id="sm_type" name="type" required>
                            <?php foreach ($manualTypes as $tKey => $tLabel): ?>
                                <option value="<?= e($tKey) ?>"><?= e($tLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sm_supplier"><?= elang('admin.stock.supplier_opt') ?></label>
                        <select id="sm_supplier" name="supplier_id">
                            <option value=""><?= elang('admin.stock.none') ?></option>
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?= (int) $sup['id'] ?>"><?= e($sup['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sm_qty"><?= elang('cart.quantity') ?></label>
                        <input id="sm_qty" type="number" name="quantity" min="1" value="1" required>
                    </div>
                    <div class="form-group">
                        <label for="sm_cost"><?= elang('admin.stock.unit_cost') ?></label>
                        <input id="sm_cost" type="number" name="unit_cost" step="0.01" min="0" placeholder="<?= elang('admin.stock.auto_blank') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="sm_ref"><?= elang('admin.stock.reference') ?></label>
                        <input id="sm_ref" type="text" name="reference" placeholder="PO-2026-04">
                    </div>
                    <div class="form-group">
                        <label for="sm_notes"><?= elang('admin.suppliers.notes') ?></label>
                        <input id="sm_notes" type="text" name="notes" placeholder="">
                    </div>
                </div>
                <div class="app-modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close><?= elang('modal.cancel') ?></button>
                    <button type="submit" class="btn"><?= elang('admin.stock.record_btn') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
