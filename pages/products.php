<?php
$search = (string) getParam('search', '');
$categorySlug = (string) ($pageParams['categorySlug'] ?? getParam('category', ''));
$categoryId = null;
$activeCategory = null;

if ($categorySlug !== '') {
    $activeCategory = Category::findBySlug($categorySlug);
    if (!$activeCategory && isset($pageParams['categorySlug'])) {
        http_response_code(404);
        renderPage('404', ['title' => '404', 'path' => requestPath()], 'app');
        return;
    }
    if ($activeCategory) {
        $categoryId = (int) $activeCategory['id'];
    }
}

$products = Product::all([
    'search' => $search,
    'category_id' => $categoryId,
]);
$categories = Category::all();
$title = $activeCategory ? $activeCategory['name'] : lang('catalog.all_products');

require rootPath('includes/header.php');
?>

<div class="catalog-layout">
    <aside class="catalog-sidebar card">
        <h3><?= elang('catalog.categories') ?></h3>
        <ul class="category-list">
            <li>
                <a href="<?= e(siteUrl('/products')) ?>" class="<?= empty($activeCategory) ? 'active' : '' ?>">
                    <?= elang('catalog.all_products') ?>
                </a>
            </li>
            <?php foreach ($categories as $category): ?>
                <li>
                    <a href="<?= e(siteUrl('/categories/' . $category['slug'])) ?>"
                       class="<?= (!empty($activeCategory) && (int) $activeCategory['id'] === (int) $category['id']) ? 'active' : '' ?>">
                        <?= e($category['name']) ?>
                        <span class="muted">(<?= (int) $category['product_count'] ?>)</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <section class="catalog-main">
        <div class="section-header">
            <div>
                <h2><?= e($activeCategory['name'] ?? lang('catalog.all_products')) ?></h2>
                <?php if (!empty($search)): ?>
                    <p class="muted"><?= elang('catalog.search_results', ['term' => $search]) ?></p>
                <?php elseif (!empty($activeCategory['description'])): ?>
                    <p class="muted"><?= e($activeCategory['description']) ?></p>
                <?php endif; ?>
            </div>
            <span class="muted"><?= elang('catalog.product_count', ['count' => count($products)]) ?></span>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-state card">
                <h3><?= elang('catalog.none_found') ?></h3>
                <p class="muted"><?= elang('catalog.none_found_hint') ?></p>
                <a href="<?= e(siteUrl('/products')) ?>" class="btn"><?= elang('catalog.reset_filters') ?></a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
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
        <?php endif; ?>
    </section>
</div>

<?php require rootPath('includes/footer.php'); ?>
