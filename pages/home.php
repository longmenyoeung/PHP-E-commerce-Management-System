<?php
$featuredProducts = Product::featured(4);
$categories = Category::all();
$title = __('home.title');

require base_path('includes/header.php');
?>

<section class="hero card">
    <div class="hero-content">
        <span class="pill"><?= e__('home.pill') ?></span>
        <h1><?= e__('home.hero_title') ?></h1>
        <p class="muted"><?= e__('home.hero_subtitle', ['amount' => money(setting('app.free_shipping_threshold', 100))]) ?></p>
        <div class="hero-actions">
            <a href="<?= e(url('/products')) ?>" class="btn"><?= e__('home.shop_all') ?></a>
            <?php if (!is_logged_in()): ?>
                <a href="<?= e(url('/register')) ?>" class="btn btn-secondary"><?= e__('footer.create_account') ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-header">
        <h2><?= e__('home.shop_by_category') ?></h2>
        <a href="<?= e(url('/products')) ?>"><?= e__('home.view_all') ?> &rarr;</a>
    </div>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-card card" href="<?= e(url('/categories/' . $category['slug'])) ?>">
                <h3><?= e($category['name']) ?></h3>
                <p class="muted"><?= e__('home.items_count', ['count' => (int) $category['product_count']]) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="section-header">
        <h2><?= e__('home.featured_products') ?></h2>
        <a href="<?= e(url('/products')) ?>"><?= e__('home.browse_catalog') ?> &rarr;</a>
    </div>
    <div class="product-grid">
        <?php foreach ($featuredProducts as $product): ?>
            <article class="product-card card">
                <a href="<?= e(url('/products/' . $product['slug'])) ?>" class="product-thumb">
                    <img src="<?= e(upload_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                </a>
                <div class="product-body">
                    <small class="muted"><?= e($product['category_name']) ?></small>
                    <h3>
                        <a href="<?= e(url('/products/' . $product['slug'])) ?>"><?= e($product['name']) ?></a>
                    </h3>
                    <div class="product-footer">
                        <strong class="price"><?= e(money($product['price'])) ?></strong>
                        <?php if ((int) $product['stock'] > 0): ?>
                            <form action="<?= e(url('/cart/add')) ?>" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-sm"><?= e__('home.add_to_cart') ?></button>
                            </form>
                        <?php else: ?>
                            <span class="tag tag-danger"><?= e__('home.out_of_stock') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php require base_path('includes/footer.php'); ?>
