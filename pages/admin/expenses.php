<?php
if (!Auth::requireAdmin()) {
    return;
}

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo('/admin/expenses');
        return;
    }

    $action = $pageParams['expAction'] ?? 'store';
    $expId = isset($pageParams['expId']) ? (int) $pageParams['expId'] : 0;

    if ($action === 'delete') {
        Expense::delete($expId);
        setFlash('success', lang('msg.exp_deleted'));
        redirectTo('/admin/expenses');
        return;
    }

    $titleInput = postParam('title');
    $amount = postParam('amount');
    $date = (string) postParam('expense_date', date('Y-m-d'));

    if (strlen($titleInput) < 2) {
        setFlash('error', lang('msg.exp_title_min'));
        redirectTo('/admin/expenses');
        return;
    }
    if (!is_numeric($amount) || (float) $amount <= 0) {
        setFlash('error', lang('msg.exp_amount_pos'));
        redirectTo('/admin/expenses');
        return;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        setFlash('error', lang('msg.exp_date_invalid'));
        redirectTo('/admin/expenses');
        return;
    }

    $category = in_array(postParam('category'), Expense::CATEGORIES, true)
        ? postParam('category')
        : 'Other';

    Expense::create([
        'supplier_id' => postParam('supplier_id'),
        'user_id' => currentUser()['id'] ?? null,
        'category' => $category,
        'title' => $titleInput,
        'amount' => (float) $amount,
        'expense_date' => $date,
        'reference' => postParam('reference'),
        'notes' => postParam('notes'),
    ]);

    setFlash('success', lang('msg.exp_recorded'));
    redirectTo('/admin/expenses');
    return;
}

$filters = [
    'category' => (string) getParam('category', 'all'),
    'from' => (string) getParam('from', ''),
    'to' => (string) getParam('to', ''),
];

$expenses = Expense::all($filters);
$totalExpense = Expense::total($filters);
$categories = Expense::CATEGORIES;
$suppliers = Supplier::active();
$title = lang('admin.expenses');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.expenses.subtitle') ?></p>
    <div class="actions-cell">
        <a href="<?= e(siteUrl('/admin/income')) ?>" class="btn btn-sm btn-secondary"><?= elang('admin.expenses.profit_link') ?> &rarr;</a>
        <button type="button" class="btn btn-sm" data-open-modal="expense-modal">+ <?= elang('admin.expenses.add') ?></button>
    </div>
</div>

<section class="card income-filter-card">
    <form action="<?= e(siteUrl('/admin/expenses')) ?>" method="GET" class="income-filter-form">
        <div class="income-filter-field">
            <label for="exp_f_cat"><?= elang('admin.expenses.category') ?></label>
            <select id="exp_f_cat" name="category">
                <option value="all"><?= elang('admin.expenses.all_categories') ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="exp_f_from"><?= elang('admin.stock.from') ?></label>
            <input id="exp_f_from" type="date" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="exp_f_to"><?= elang('admin.stock.to') ?></label>
            <input id="exp_f_to" type="date" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="income-filter-actions">
            <button type="submit" class="btn btn-sm"><?= elang('admin.stock.filter_btn') ?></button>
            <a href="<?= e(siteUrl('/admin/expenses')) ?>" class="btn btn-sm btn-secondary"><?= elang('income.reset') ?></a>
        </div>
        <div class="income-filter-field">
            <label><?= elang('admin.expenses.total_matching') ?></label>
            <strong><?= e(formatMoney($totalExpense)) ?></strong>
        </div>
    </form>
</section>

<section class="card">
    <div class="section-header">
        <h3 class="admin-card-title"><?= elang('admin.expenses.recorded') ?></h3>
        <span class="muted"><?= elang('admin.expenses.items_count', ['count' => count($expenses)]) ?></span>
    </div>
    <?php if (empty($expenses)): ?>
        <p class="muted"><?= elang('admin.expenses.none') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('orders.date') ?></th>
                    <th><?= elang('admin.expenses.title_cat') ?></th>
                    <th><?= elang('admin.expenses.vendor_ref') ?></th>
                    <th class="num-col"><?= elang('admin.expenses.amount') ?></th>
                    <th><?= elang('admin.products.actions') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($expenses as $exp): ?>
                    <tr>
                        <td><?= e($exp['expense_date']) ?></td>
                        <td>
                            <strong><?= e($exp['title']) ?></strong><br>
                            <span class="tag"><?= e($exp['category']) ?></span>
                        </td>
                        <td>
                            <?= e($exp['supplier_name'] ?: '-') ?>
                            <?php if (!empty($exp['reference'])): ?>
                                <br><small class="muted"><code><?= e($exp['reference']) ?></code></small>
                            <?php endif; ?>
                        </td>
                        <td class="num-col"><strong><?= e(formatMoney($exp['amount'])) ?></strong></td>
                        <td>
                            <form action="<?= e(siteUrl('/admin/expenses/' . $exp['id'] . '/delete')) ?>" method="POST" data-confirm="<?= elang('admin.expenses.delete_confirm') ?>">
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

<div class="app-modal-backdrop" id="expense-modal" hidden role="dialog" aria-modal="true" aria-labelledby="expense-modal-title">
    <div class="app-modal">
        <div class="app-modal-header">
            <h3 id="expense-modal-title"><?= elang('admin.expenses.add') ?></h3>
            <button type="button" class="app-modal-close" data-modal-close aria-label="<?= elang('modal.close') ?>">&times;</button>
        </div>
        <div class="app-modal-body">
            <form action="<?= e(siteUrl('/admin/expenses')) ?>" method="POST" class="stack-form">
                <?= csrfInput() ?>
                <div class="form-group">
                    <label for="exp_title"><?= elang('admin.expenses.title_label') ?></label>
                    <input id="exp_title" type="text" name="title" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="exp_cat"><?= elang('admin.expenses.category') ?></label>
                        <select id="exp_cat" name="category" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="exp_amount"><?= elang('admin.expenses.amount_label') ?></label>
                        <input id="exp_amount" type="number" name="amount" step="0.01" min="0.01" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="exp_date"><?= elang('admin.expenses.date_label') ?></label>
                        <input id="exp_date" type="date" name="expense_date" value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="exp_supplier"><?= elang('admin.expenses.vendor_opt') ?></label>
                        <select id="exp_supplier" name="supplier_id">
                            <option value=""><?= elang('admin.stock.none') ?></option>
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?= (int) $sup['id'] ?>"><?= e($sup['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="exp_ref"><?= elang('admin.expenses.ref_opt') ?></label>
                    <input id="exp_ref" type="text" name="reference" placeholder="INV-2026-10">
                </div>
                <div class="form-group">
                    <label for="exp_notes"><?= elang('admin.suppliers.notes') ?></label>
                    <textarea id="exp_notes" name="notes" rows="2"></textarea>
                </div>
                <div class="app-modal-actions">
                    <button type="button" class="btn btn-secondary" data-modal-close><?= elang('modal.cancel') ?></button>
                    <button type="submit" class="btn"><?= elang('admin.expenses.record_btn') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
