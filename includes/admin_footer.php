<?php
$scriptVer = @filemtime(rootPath('public/assets/js/app.js')) ?: 1;
$jsI18n = [
    'show' => lang('auth.show'),
    'hide' => lang('auth.hide'),
    'revenue' => lang('dash.revenue'),
    'orders' => lang('admin.orders'),
    'shoppingCarts' => lang('dash.shopping_carts'),
    'noActivity' => lang('chart.no_activity'),
];
?>
        </div>
    </div>
</div>
<script>window.APP_I18N = <?= json_encode($jsI18n, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(assetUrl('js/app.js')) ?>?v=<?= (int) $scriptVer ?>"></script>
</body>
</html>
<?php clearOldInput(); ?>
