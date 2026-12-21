<div class="empty-state card">
    <h2><?= e__('error.404_title') ?></h2>
    <p class="muted"><?= e__('error.404_desc', ['path' => $path ?? '']) ?></p>
    <a href="<?= e(url('/')) ?>" class="btn"><?= e__('error.back_home') ?></a>
</div>
