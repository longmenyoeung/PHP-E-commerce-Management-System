<?php
$scriptVer = @filemtime(base_path('public/assets/js/app.js')) ?: 1;
$jsI18n = [
    'show' => __('auth.show'),
    'hide' => __('auth.hide'),
    'revenue' => __('dash.revenue'),
    'orders' => __('admin.orders'),
    'shoppingCarts' => __('dash.shopping_carts'),
    'noActivity' => __('chart.no_activity'),
];
?>
        </div>
    </div>
</div>
<script>window.APP_I18N = <?= json_encode($jsI18n, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>?v=<?= (int) $scriptVer ?>"></script>
</body>
</html>
<?php clear_old_input(); ?>
