<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\CartService;

/**
 * CartController
 *
 * Displays the shopping cart and handles Add, Update, Remove, and Clear actions.
 */
class CartController extends Controller
{
    private $cartService;

    public function __construct()
    {
        $this->cartService = new CartService();
    }

    public function index()
    {
        $summary = $this->cartService->getCartSummary();

        return $this->view('cart/index', [
            'title' => __('cart.title'),
            'summary' => $summary,
        ]);
    }

    public function add(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->back('/products');
        }

        $productId = (int) $request->input('product_id', 0);
        $quantity = (int) $request->input('quantity', 1);

        $result = $this->cartService->addItem($productId, $quantity);
        flash($result['ok'] ? 'success' : 'error', $result['message']);

        return $this->back('/cart');
    }

    public function update(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/cart');
        }

        $productId = (int) $request->input('product_id', 0);
        $quantity = (int) $request->input('quantity', 1);

        $result = $this->cartService->updateQuantity($productId, $quantity);
        flash($result['ok'] ? 'success' : 'error', $result['message']);

        return $this->redirect('/cart');
    }

    public function remove(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/cart');
        }

        $productId = (int) $request->input('product_id', 0);
        $this->cartService->removeItem($productId);
        flash('success', __('msg.cart_removed'));

        return $this->redirect('/cart');
    }

    public function clear(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/cart');
        }

        $this->cartService->clearCart();
        flash('success', __('msg.cart_cleared'));

        return $this->redirect('/cart');
    }
}
