<?php
$featuredProducts = Product::featured(4);
$popularProducts = Product::all(['limit' => 3]);
$categories = Category::all();
$title = lang('home.title');

require rootPath('includes/header.php');
?>

<section class="hero hero-editorial card">
    <div class="hero-content">
        <span class="hero-eyebrow"><?= elang('home.pill') ?></span>
        <h1><?= elang('home.hero_title') ?></h1>
        <p class="hero-subtitle"><?= elang('home.hero_subtitle', ['amount' => formatMoney(FREE_SHIPPING_THRESHOLD)]) ?></p>
        <div class="hero-actions">
            <a href="<?= e(siteUrl('/products')) ?>" class="btn btn-accent"><?= elang('home.shop_all') ?> &rarr;</a>
            <?php if (!isLoggedIn()): ?>
                <a href="<?= e(siteUrl('/register')) ?>" class="btn btn-ghost"><?= elang('footer.create_account') ?></a>
            <?php else: ?>
                <a href="<?= e(siteUrl('/orders')) ?>" class="btn btn-ghost"><?= elang('nav.orders') ?></a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero-showcase" aria-label="<?= elang('home.featured_products') ?>">
        <div class="hero-glow" aria-hidden="true"></div>
        <div class="hero-portrait-frame">
            <img src="<?= e(assetUrl('images/hero-model.jpg')) ?>" alt="<?= e(APP_NAME) ?>">
        </div>
        <?php if (!empty($featuredProducts)): ?>
            <div class="hero-mini-grid">
                <?php foreach (array_slice($featuredProducts, 0, 4) as $idx => $spot): ?>
                    <a href="<?= e(siteUrl('/products/' . $spot['slug'])) ?>" class="hero-mini-card float-pos-<?= (int) $idx ?>">
                        <div class="hero-mini-img">
                            <img src="<?= e(uploadUrl($spot['image'])) ?>" alt="<?= e($spot['name']) ?>">
                        </div>
                        <div class="hero-mini-meta">
                            <strong><?= e($spot['name']) ?></strong>
                            <span><?= e(formatMoney($spot['price'])) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="trust-strip card" aria-label="<?= elang('footer.customer_care') ?>">
    <div class="trust-item">
        <span class="trust-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h12m0 0l-3.5-3.5M15 12l-3.5 3.5M16 5h3l2 4v6h-2m-8 4a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        </span>
        <div>
            <strong><?= elang('home.trust_shipping_title') ?></strong>
            <small class="muted"><?= elang('home.trust_shipping_sub', ['amount' => formatMoney(FREE_SHIPPING_THRESHOLD)]) ?></small>
        </div>
    </div>
    <div class="trust-item">
        <span class="trust-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 5-3.5 8.5-7 9-3.5-.5-7-4-7-9V7l7-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l1.75 1.75 3.25-3.5"/></svg>
        </span>
        <div>
            <strong><?= elang('home.trust_secure_title') ?></strong>
            <small class="muted"><?= elang('home.trust_secure_sub') ?></small>
        </div>
    </div>
    <div class="trust-item">
        <span class="trust-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.6 5.3 5.9.8-4.2 4.1 1 5.8L12 16.3 6.7 19l1-5.8-4.2-4.1 5.9-.8L12 3z"/></svg>
        </span>
        <div>
            <strong><?= elang('home.trust_quality_title') ?></strong>
            <small class="muted"><?= elang('home.trust_quality_sub') ?></small>
        </div>
    </div>
    <div class="trust-item">
        <span class="trust-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        </span>
        <div>
            <strong><?= elang('home.trust_support_title') ?></strong>
            <small class="muted"><?= elang('home.trust_support_sub') ?></small>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-header">
        <h2><?= elang('home.shop_by_category') ?></h2>
        <a href="<?= e(siteUrl('/products')) ?>" class="section-link"><?= elang('home.view_all') ?> &rarr;</a>
    </div>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-card category-card--visual card" href="<?= e(siteUrl('/categories/' . $category['slug'])) ?>">
                <div class="category-thumb">
                    <img src="<?= e(uploadUrl($category['preview_image'] ?? '')) ?>" alt="<?= e($category['name']) ?>">
                </div>
                <div class="category-meta">
                    <div>
                        <h3><?= e($category['name']) ?></h3>
                        <p class="muted"><?= elang('home.items_count', ['count' => (int) $category['product_count']]) ?></p>
                    </div>
                    <span class="category-arrow"><?= elang('home.shop_now') ?> &rarr;</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="section-header">
        <h2><?= elang('home.featured_products') ?></h2>
        <a href="<?= e(siteUrl('/products')) ?>" class="section-link"><?= elang('home.browse_catalog') ?> &rarr;</a>
    </div>
    <div class="product-grid">
        <?php foreach ($featuredProducts as $product): ?>
            <article class="product-card product-card--studio card">
                <a href="<?= e(siteUrl('/products/' . $product['slug'])) ?>" class="product-thumb">
                    <?php if ((int) $product['stock'] > 0): ?>
                        <span class="product-badge product-badge--dark"><?= elang('home.featured_badge') ?></span>
                    <?php else: ?>
                        <span class="product-badge product-badge--danger"><?= elang('home.out_of_stock') ?></span>
                    <?php endif; ?>
                    <img src="<?= e(uploadUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                </a>
                <div class="product-body">
                    <small class="product-cat muted"><?= e($product['category_name']) ?></small>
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
                                <button type="submit" class="btn btn-icon-cart" title="<?= elang('home.add_to_cart') ?>" aria-label="<?= elang('home.add_to_cart') ?>: <?= e($product['name']) ?>">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 5h12M9 21a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"/></svg>
                                    <span class="btn-icon-label"><?= elang('home.add_to_cart') ?></span>
                                </button>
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

<?php if (!empty($popularProducts)): ?>
    <section class="section">
        <div class="section-header">
            <h2><?= elang('home.spotlight_title') ?></h2>
            <a href="<?= e(siteUrl('/products')) ?>" class="section-link"><?= elang('home.view_all') ?> &rarr;</a>
        </div>
        <div class="spotlight-grid">
            <?php foreach ($popularProducts as $pick): ?>
                <article class="spotlight-card card">
                    <a href="<?= e(siteUrl('/products/' . $pick['slug'])) ?>" class="spotlight-thumb">
                        <img src="<?= e(uploadUrl($pick['image'])) ?>" alt="<?= e($pick['name']) ?>">
                    </a>
                    <div class="spotlight-body">
                        <span class="product-badge product-badge--warm"><?= e($pick['category_name']) ?></span>
                        <h3><a href="<?= e(siteUrl('/products/' . $pick['slug'])) ?>"><?= e($pick['name']) ?></a></h3>
                        <strong class="price"><?= e(formatMoney($pick['price'])) ?></strong>
                        <p class="spotlight-desc muted"><?= e(mb_strimwidth((string) ($pick['description'] ?? ''), 0, 72, '...')) ?></p>
                        <?php if ((int) $pick['stock'] > 0): ?>
                            <form action="<?= e(siteUrl('/cart/add')) ?>" method="POST" class="spotlight-form">
                                <?= csrfInput() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $pick['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-sm btn-dark"><?= elang('home.quick_add') ?></button>
                            </form>
                        <?php else: ?>
                            <span class="tag tag-danger"><?= elang('home.out_of_stock') ?></span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="section promo-banners">
    <div class="promo-banner promo-banner--warm">
        <div class="promo-banner-copy">
            <span class="promo-tag"><?= elang('home.banner_left_tag') ?></span>
            <h3><?= elang('home.banner_left_title') ?></h3>
            <p><?= elang('home.banner_left_sub', ['amount' => formatMoney(FREE_SHIPPING_THRESHOLD)]) ?></p>
            <a href="<?= e(siteUrl('/products')) ?>" class="btn btn-white btn-sm"><?= elang('home.banner_left_cta') ?></a>
        </div>
        <?php if (!empty($featuredProducts[0])): ?>
            <div class="promo-banner-media" aria-hidden="true">
                <img src="<?= e(uploadUrl($featuredProducts[0]['image'])) ?>" alt="">
            </div>
        <?php endif; ?>
    </div>

    <div class="promo-banner promo-banner--dark">
        <div class="promo-banner-copy">
            <span class="promo-tag promo-tag--outline"><?= elang('home.banner_right_tag') ?></span>
            <h3><?= elang('home.banner_right_title') ?></h3>
            <p><?= elang('home.banner_right_sub') ?></p>
            <a href="<?= e(siteUrl('/products')) ?>" class="btn btn-white btn-sm"><?= elang('home.banner_right_cta') ?></a>
        </div>
        <?php if (!empty($featuredProducts[1])): ?>
            <div class="promo-banner-media" aria-hidden="true">
                <img src="<?= e(uploadUrl($featuredProducts[1]['image'])) ?>" alt="">
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require rootPath('includes/footer.php'); ?>
