<div class="empty-state card">
    <h2><?= elang('error.404_title') ?></h2>
    <p class="muted"><?= elang('error.404_desc', ['path' => $path ?? '']) ?></p>
    <a href="<?= e(siteUrl('/')) ?>" class="btn"><?= elang('error.back_home') ?></a>
</div>
