<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index(): Response
    {
        $featuredProducts = Product::featured(4);
        $latestProducts = Product::all(['limit' => 8]);
        $categories = Category::all();

        return $this->view('home/index', [
            'title' => __('home.title'),
            'featuredProducts' => $featuredProducts,
            'latestProducts' => $latestProducts,
            'categories' => $categories,
        ]);
    }
}
