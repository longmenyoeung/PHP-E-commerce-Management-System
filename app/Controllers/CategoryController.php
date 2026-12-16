<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use App\Models\Product;

class CategoryController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        $category = Category::findBySlug($slug);
        if (!$category) {
            return (new Response())->html(view_render('errors/404', ['path' => $request->path()]), 404);
        }

        $products = Product::all(['category_id' => (int) $category['id']]);

        return $this->view('products/index', [
            'title' => $category['name'],
            'products' => $products,
            'categories' => Category::all(),
            'search' => '',
            'activeCategory' => $category,
        ]);
    }
}
