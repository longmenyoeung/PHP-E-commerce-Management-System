<?php
if (!Auth::requireAdmin()) {
    return;
}

if (request_method() === 'POST') {
    if (!verify_csrf_request()) {
        redirect_to('/admin/expenses');
        return;
    }

    $action = $routeParams['expAction'] ?? 'store';
    $expId = isset($routeParams['expId']) ? (int) $routeParams['expId'] : 0;

    if ($action === 'delete') {
        Expense::delete($expId);
        flash('success', __('msg.exp_deleted'));
        redirect_to('/admin/expenses');
        return;
    }

    $titleInput = post_value('title');
    $amount = post_value('amount');
    $date = (string) post_value('expense_date', date('Y-m-d'));

    if (strlen($titleInput) < 2) {
        flash('error', __('msg.exp_title_min'));
        redirect_to('/admin/expenses');
        return;
    }
    if (!is_numeric($amount) || (float) $amount <= 0) {
        flash('error', __('msg.exp_amount_pos'));
        redirect_to('/admin/expenses');
        return;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        flash('error', __('msg.exp_date_invalid'));
        redirect_to('/admin/expenses');
        return;
    }

    $category = in_array(post_value('category'), Expense::CATEGORIES, true)
        ? post_value('category')
        : 'Other';

    Expense::create([
        'supplier_id' => post_value('supplier_id'),
        'user_id' => auth_user()['id'] ?? null,
        'category' => $category,
        'title' => $titleInput,
        'amount' => (float) $amount,
        'expense_date' => $date,
        'reference' => post_value('reference'),
        'notes' => post_value('notes'),
    ]);

    flash('success', __('msg.exp_recorded'));
    redirect_to('/admin/expenses');
    return;
}

$filters = [
    'category' => (string) get_value('category', 'all'),
    'from' => (string) get_value('from', ''),
    'to' => (string) get_value('to', ''),
];

$expenses = Expense::all($filters);
$totalExpense = Expense::total($filters);
$categories = Expense::CATEGORIES;
$suppliers = Supplier::active();
$title = __('admin.expenses');

require base_path('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= e__('admin.expenses.subtitle') ?></p>
    <a href="<?= e(url('/admin/income')) ?>" class="btn btn-sm btn-secondary"><?= e__('admin.expenses.profit_link') ?> &rarr;</a>
</div>

<section class="card income-filter-card">
    <form action="<?= e(url('/admin/expenses')) ?>" method="GET" class="income-filter-form">
        <div class="income-filter-field">
            <label for="exp_f_cat"><?= e__('admin.expenses.category') ?></label>
            <select id="exp_f_cat" name="category">
                <option value="all"><?= e__('admin.expenses.all_categories') ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="exp_f_from"><?= e__('admin.stock.from') ?></label>
            <input id="exp_f_from" type="date" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="exp_f_to"><?= e__('admin.stock.to') ?></label>
            <input id="exp_f_to" type="date" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="income-filter-actions">
            <button type="submit" class="btn btn-sm"><?= e__('admin.stock.filter_btn') ?></button>
            <a href="<?= e(url('/admin/expenses')) ?>" class="btn btn-sm btn-secondary"><?= e__('income.reset') ?></a>
        </div>
        <div class="income-filter-field">
            <label><?= e__('admin.expenses.total_matching') ?></label>
            <strong><?= e(money($totalExpense)) ?></strong>
        </div>
    </form>
</section>

<div class="admin-grid">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= e__('admin.expenses.recorded') ?></h3>
            <span class="muted"><?= e__('admin.expenses.items_count', ['count' => count($expenses)]) ?></span>
        </div>
        <?php if (empty($expenses)): ?>
            <p class="muted"><?= e__('admin.expenses.none') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= e__('orders.date') ?></th>
                        <th><?= e__('admin.expenses.title_cat') ?></th>
                        <th><?= e__('admin.expenses.vendor_ref') ?></th>
                        <th class="num-col"><?= e__('admin.expenses.amount') ?></th>
                        <th></th>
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
                            <td class="num-col"><strong><?= e(money($exp['amount'])) ?></strong></td>
                            <td>
                                <form action="<?= e(url('/admin/expenses/' . $exp['id'] . '/delete')) ?>" method="POST" data-confirm="<?= e__('admin.expenses.delete_confirm') ?>">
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
            <h3 class="admin-card-title"><?= e__('admin.expenses.add') ?></h3>
        </div>
        <form action="<?= e(url('/admin/expenses')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="exp_title"><?= e__('admin.expenses.title_label') ?></label>
                <input id="exp_title" type="text" name="title" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="exp_cat"><?= e__('admin.expenses.category') ?></label>
                    <select id="exp_cat" name="category" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="exp_amount"><?= e__('admin.expenses.amount_label') ?></label>
                    <input id="exp_amount" type="number" name="amount" step="0.01" min="0.01" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="exp_date"><?= e__('admin.expenses.date_label') ?></label>
                    <input id="exp_date" type="date" name="expense_date" value="<?= e(date('Y-m-d')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="exp_supplier"><?= e__('admin.expenses.vendor_opt') ?></label>
                    <select id="exp_supplier" name="supplier_id">
                        <option value=""><?= e__('admin.stock.none') ?></option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= (int) $sup['id'] ?>"><?= e($sup['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="exp_ref"><?= e__('admin.expenses.ref_opt') ?></label>
                <input id="exp_ref" type="text" name="reference" placeholder="INV-2026-10">
            </div>
            <div class="form-group">
                <label for="exp_notes"><?= e__('admin.suppliers.notes') ?></label>
                <textarea id="exp_notes" name="notes" rows="2"></textarea>
            </div>
            <button type="submit" class="btn"><?= e__('admin.expenses.record_btn') ?></button>
        </form>
    </section>
</div>

<?php require base_path('includes/admin_footer.php'); ?>
