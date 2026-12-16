<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use App\Models\Product;

/**
 * ProductController (Storefront)
 *
 * Shows the product list page (with search/category filter) and single product details.
 */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = (string) $request->query('search', '');
        $categorySlug = (string) $request->query('category', '');
        $categoryId = null;
        $activeCategory = null;

        if ($categorySlug !== '') {
            $activeCategory = Category::findBySlug($categorySlug);
            if ($activeCategory) {
                $categoryId = (int) $activeCategory['id'];
            }
        }

        $products = Product::all([
            'search' => $search,
            'category_id' => $categoryId,
        ]);

        return $this->view('products/index', [
            'title' => $activeCategory ? $activeCategory['name'] : __('catalog.all_products'),
            'products' => $products,
            'categories' => Category::all(),
            'search' => $search,
            'activeCategory' => $activeCategory,
        ]);
    }

    public function show(Request $request, $slug)
    {
        $product = Product::findBySlug($slug);

        if (!$product || (int) $product['is_active'] !== 1) {
            $response = new Response();
            return $response->html(view_render('errors/404', ['path' => $request->path()]), 404);
        }

        // Load up to 4 other products from the same category
        $sameCategory = Product::all([
            'category_id' => $product['category_id'],
            'limit' => 5,
        ]);

        $relatedProducts = [];
        foreach ($sameCategory as $item) {
            if ((int) $item['id'] !== (int) $product['id']) {
                $relatedProducts[] = $item;
            }
            if (count($relatedProducts) >= 4) {
                break;
            }
        }

        return $this->view('products/show', [
            'title' => $product['name'],
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
