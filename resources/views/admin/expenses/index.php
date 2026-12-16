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
                    <option value="<?= e($cat) ?>" <?= ($filters['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="exp_f_from"><?= e__('admin.stock.from') ?></label>
            <input id="exp_f_from" type="date" name="from" value="<?= e($filters['from'] ?? '') ?>">
        </div>
        <div class="income-filter-field">
            <label for="exp_f_to"><?= e__('admin.stock.to') ?></label>
            <input id="exp_f_to" type="date" name="to" value="<?= e($filters['to'] ?? '') ?>">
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
