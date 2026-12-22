<?php
$scriptVer = @filemtime(rootPath('public/assets/js/app.js')) ?: 1;
$jsI18n = [
    'show' => lang('auth.show'),
    'hide' => lang('auth.hide'),
    'revenue' => lang('dash.revenue'),
    'orders' => lang('admin.orders'),
    'shoppingCarts' => lang('dash.shopping_carts'),
    'noActivity' => lang('chart.no_activity'),
    'confirmTitle' => lang('modal.confirm_title'),
    'confirmDelete' => lang('modal.confirm_delete'),
    'cancel' => lang('modal.cancel'),
    'addProductTitle' => lang('admin.products.add_title'),
    'editProductTitle' => lang('admin.products.edit_title'),
    'createProductBtn' => lang('admin.products.create_btn'),
    'updateProductBtn' => lang('admin.products.update_btn'),
    'addCategoryTitle' => lang('admin.categories.add_new'),
    'editCategoryTitle' => lang('admin.categories.edit_title'),
    'createCategoryBtn' => lang('admin.categories.create_btn'),
    'saveCategoryBtn' => lang('admin.categories.save'),
    'addSupplierTitle' => lang('admin.suppliers.add'),
    'editSupplierTitle' => lang('admin.suppliers.edit_title'),
    'saveSupplierBtn' => lang('admin.suppliers.update_btn'),
    'ordersPollUrl' => siteUrl('/admin/orders/poll'),
    'newOrderTitle' => lang('admin.new_order_title'),
    'viewOrder' => lang('admin.view_order'),
    'soundOn' => lang('admin.sound_on'),
    'soundOff' => lang('admin.sound_off'),
];
?>
        </div>
    </div>
</div>

<div class="app-modal-backdrop" id="app-confirm-modal" hidden role="dialog" aria-modal="true" aria-labelledby="app-confirm-title">
    <div class="app-modal app-modal--sm">
        <div class="app-modal-body app-confirm-body">
            <span class="app-confirm-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            </span>
            <h3 id="app-confirm-title"><?= elang('modal.confirm_title') ?></h3>
            <p class="muted" id="app-confirm-message"></p>
            <div class="app-modal-actions app-confirm-actions">
                <button type="button" class="btn btn-secondary" data-modal-close><?= elang('modal.cancel') ?></button>
                <button type="button" class="btn btn-danger" id="app-confirm-submit"><?= elang('modal.confirm_delete') ?></button>
            </div>
        </div>
    </div>
</div>

<div class="admin-order-toast" id="admin-order-toast" hidden role="status" aria-live="polite">
    <span class="admin-order-toast-icon" aria-hidden="true">
        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zM10 18a3 3 0 01-3-3h6a3 3 0 01-3 3z"/></svg>
    </span>
    <div class="admin-order-toast-body">
        <strong id="admin-order-toast-title"><?= elang('admin.new_order_title') ?></strong>
        <p id="admin-order-toast-meta"></p>
        <a href="<?= e(siteUrl('/admin/orders')) ?>" class="btn btn-sm" id="admin-order-toast-link"><?= elang('admin.view_order') ?> &rarr;</a>
    </div>
    <button type="button" class="admin-order-toast-close" id="admin-order-toast-close" aria-label="<?= elang('modal.close') ?>">&times;</button>
</div>

<script>window.APP_I18N = <?= json_encode($jsI18n, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(assetUrl('js/app.js')) ?>?v=<?= (int) $scriptVer ?>"></script>
</body>
</html>
<?php clearOldInput(); ?>
