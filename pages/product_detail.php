<?php
$slug = (string) ($pageParams['slug'] ?? '');
$product = Product::findBySlug($slug);

if (!$product || (int) $product['is_active'] !== 1) {
    http_response_code(404);
    renderPage('404', ['title' => '404', 'path' => requestPath()], 'app');
    return;
}

$relatedProducts = Product::related((int) $product['category_id'], (int) $product['id'], 4);
$title = $product['name'];

require rootPath('includes/header.php');
?>

<nav class="breadcrumb">
    <a href="<?= e(siteUrl('/')) ?>"><?= elang('footer.home') ?></a> /
    <a href="<?= e(siteUrl('/categories/' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> /
    <span><?= e($product['name']) ?></span>
</nav>

<div class="product-detail card">
    <div class="product-detail-media">
        <img src="<?= e(uploadUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>">
    </div>

    <div class="product-detail-info">
        <small class="muted"><?= elang('product.sku') ?>: <?= e($product['sku']) ?> &bull; <?= e($product['category_name']) ?></small>
        <h1><?= e($product['name']) ?></h1>
        <p class="detail-price"><?= e(formatMoney($product['price'])) ?></p>

        <p class="detail-description"><?= nl2br(e($product['description'] ?: lang('product.no_description'))) ?></p>

        <p class="stock-line">
            <?php if ((int) $product['stock'] > 0): ?>
                <span class="tag tag-success"><?= elang('product.in_stock', ['count' => (int) $product['stock']]) ?></span>
            <?php else: ?>
                <span class="tag tag-danger"><?= elang('product.currently_out') ?></span>
            <?php endif; ?>
        </p>

        <?php if ((int) $product['stock'] > 0): ?>
            <form action="<?= e(siteUrl('/cart/add')) ?>" method="POST" class="add-cart-form">
                <?= csrfInput() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <label for="quantity"><?= elang('product.qty') ?></label>
                <input id="quantity" type="number" name="quantity" value="1" min="1" max="<?= (int) $product['stock'] ?>">
                <button type="submit" class="btn"><?= elang('home.add_to_cart') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($relatedProducts)): ?>
    <section class="section">
        <div class="section-header">
            <h2><?= elang('product.related') ?></h2>
        </div>
        <div class="product-grid">
            <?php foreach ($relatedProducts as $item): ?>
                <article class="product-card card">
                    <a href="<?= e(siteUrl('/products/' . $item['slug'])) ?>" class="product-thumb">
                        <img src="<?= e(uploadUrl($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                    </a>
                    <div class="product-body">
                        <h3><a href="<?= e(siteUrl('/products/' . $item['slug'])) ?>"><?= e($item['name']) ?></a></h3>
                        <strong class="price"><?= e(formatMoney($item['price'])) ?></strong>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require rootPath('includes/footer.php'); ?>
