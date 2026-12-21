<?php
$search = (string) get_value('search', '');
$categorySlug = (string) ($routeParams['categorySlug'] ?? get_value('category', ''));
$categoryId = null;
$activeCategory = null;

if ($categorySlug !== '') {
    $activeCategory = Category::findBySlug($categorySlug);
    if (!$activeCategory && isset($routeParams['categorySlug'])) {
        http_response_code(404);
        render_page('404', ['title' => '404', 'path' => request_path()], 'app');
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
$title = $activeCategory ? $activeCategory['name'] : __('catalog.all_products');

require base_path('includes/header.php');
?>

<div class="catalog-layout">
    <aside class="catalog-sidebar card">
        <h3><?= e__('catalog.categories') ?></h3>
        <ul class="category-list">
            <li>
                <a href="<?= e(url('/products')) ?>" class="<?= empty($activeCategory) ? 'active' : '' ?>">
                    <?= e__('catalog.all_products') ?>
                </a>
            </li>
            <?php foreach ($categories as $category): ?>
                <li>
                    <a href="<?= e(url('/categories/' . $category['slug'])) ?>"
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
                <h2><?= e($activeCategory['name'] ?? __('catalog.all_products')) ?></h2>
                <?php if (!empty($search)): ?>
                    <p class="muted"><?= e__('catalog.search_results', ['term' => $search]) ?></p>
                <?php elseif (!empty($activeCategory['description'])): ?>
                    <p class="muted"><?= e($activeCategory['description']) ?></p>
                <?php endif; ?>
            </div>
            <span class="muted"><?= e__('catalog.product_count', ['count' => count($products)]) ?></span>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-state card">
                <h3><?= e__('catalog.none_found') ?></h3>
                <p class="muted"><?= e__('catalog.none_found_hint') ?></p>
                <a href="<?= e(url('/products')) ?>" class="btn"><?= e__('catalog.reset_filters') ?></a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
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
        <?php endif; ?>
    </section>
</div>

<?php require base_path('includes/footer.php'); ?>
