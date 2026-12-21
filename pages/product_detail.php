<?php
$slug = (string) ($routeParams['slug'] ?? '');
$product = Product::findBySlug($slug);

if (!$product || (int) $product['is_active'] !== 1) {
    http_response_code(404);
    render_page('404', ['title' => '404', 'path' => request_path()], 'app');
    return;
}

$relatedProducts = Product::related((int) $product['category_id'], (int) $product['id'], 4);
$title = $product['name'];

require base_path('includes/header.php');
?>

<nav class="breadcrumb">
    <a href="<?= e(url('/')) ?>"><?= e__('footer.home') ?></a> /
    <a href="<?= e(url('/categories/' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> /
    <span><?= e($product['name']) ?></span>
</nav>

<div class="product-detail card">
    <div class="product-detail-media">
        <img src="<?= e(upload_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
    </div>

    <div class="product-detail-info">
        <small class="muted"><?= e__('product.sku') ?>: <?= e($product['sku']) ?> &bull; <?= e($product['category_name']) ?></small>
        <h1><?= e($product['name']) ?></h1>
        <p class="detail-price"><?= e(money($product['price'])) ?></p>

        <p class="detail-description"><?= nl2br(e($product['description'] ?: __('product.no_description'))) ?></p>

        <p class="stock-line">
            <?php if ((int) $product['stock'] > 0): ?>
                <span class="tag tag-success"><?= e__('product.in_stock', ['count' => (int) $product['stock']]) ?></span>
            <?php else: ?>
                <span class="tag tag-danger"><?= e__('product.currently_out') ?></span>
            <?php endif; ?>
        </p>

        <?php if ((int) $product['stock'] > 0): ?>
            <form action="<?= e(url('/cart/add')) ?>" method="POST" class="add-cart-form">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <label for="quantity"><?= e__('product.qty') ?></label>
                <input id="quantity" type="number" name="quantity" value="1" min="1" max="<?= (int) $product['stock'] ?>">
                <button type="submit" class="btn"><?= e__('home.add_to_cart') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($relatedProducts)): ?>
    <section class="section">
        <div class="section-header">
            <h2><?= e__('product.related') ?></h2>
        </div>
        <div class="product-grid">
            <?php foreach ($relatedProducts as $item): ?>
                <article class="product-card card">
                    <a href="<?= e(url('/products/' . $item['slug'])) ?>" class="product-thumb">
                        <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                    </a>
                    <div class="product-body">
                        <h3><a href="<?= e(url('/products/' . $item['slug'])) ?>"><?= e($item['name']) ?></a></h3>
                        <strong class="price"><?= e(money($item['price'])) ?></strong>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require base_path('includes/footer.php'); ?>
