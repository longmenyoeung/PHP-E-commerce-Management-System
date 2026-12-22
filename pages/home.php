<?php
$featuredProducts = Product::featured(4);
$categories = Category::all();
$title = lang('home.title');

require rootPath('includes/header.php');
?>

<section class="hero card">
    <div class="hero-content">
        <span class="pill"><?= elang('home.pill') ?></span>
        <h1><?= elang('home.hero_title') ?></h1>
        <p class="muted"><?= elang('home.hero_subtitle', ['amount' => formatMoney(FREE_SHIPPING_THRESHOLD)]) ?></p>
        <div class="hero-actions">
            <a href="<?= e(siteUrl('/products')) ?>" class="btn"><?= elang('home.shop_all') ?></a>
            <?php if (!isLoggedIn()): ?>
                <a href="<?= e(siteUrl('/register')) ?>" class="btn btn-secondary"><?= elang('footer.create_account') ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-header">
        <h2><?= elang('home.shop_by_category') ?></h2>
        <a href="<?= e(siteUrl('/products')) ?>"><?= elang('home.view_all') ?> &rarr;</a>
    </div>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-card card" href="<?= e(siteUrl('/categories/' . $category['slug'])) ?>">
                <h3><?= e($category['name']) ?></h3>
                <p class="muted"><?= elang('home.items_count', ['count' => (int) $category['product_count']]) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="section-header">
        <h2><?= elang('home.featured_products') ?></h2>
        <a href="<?= e(siteUrl('/products')) ?>"><?= elang('home.browse_catalog') ?> &rarr;</a>
    </div>
    <div class="product-grid">
        <?php foreach ($featuredProducts as $product): ?>
            <article class="product-card card">
                <a href="<?= e(siteUrl('/products/' . $product['slug'])) ?>" class="product-thumb">
                    <img src="<?= e(uploadUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                </a>
                <div class="product-body">
                    <small class="muted"><?= e($product['category_name']) ?></small>
                    <h3>
                        <a href="<?= e(siteUrl('/products/' . $product['slug'])) ?>"><?= e($product['name']) ?></a>
                    </h3>
                    <div class="product-footer">
                        <strong class="price"><?= e(formatMoney($product['price'])) ?></strong>
                        <?php if ((int) $product['stock'] > 0): ?>
                            <form action="<?= e(siteUrl('/cart/add')) ?>" method="POST">
                                <?= csrfInput() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-sm"><?= elang('home.add_to_cart') ?></button>
                            </form>
                        <?php else: ?>
                            <span class="tag tag-danger"><?= elang('home.out_of_stock') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require rootPath('includes/footer.php'); ?>
