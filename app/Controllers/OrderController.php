<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\CartService;
use App\Services\OrderService;

/**
 * OrderController
 *
 * Handles checkout, placing an order, and viewing the customer's order history.
 */
class OrderController extends Controller
{
    private $cartService;
    private $orderService;

    public function __construct()
    {
        $this->cartService = new CartService();
        $this->orderService = new OrderService($this->cartService);
    }

    public function index()
    {
        $user = auth_user();
        $orders = Order::forUser((int) $user['id']);

        return $this->view('orders/index', [
            'title' => __('orders.title'),
            'orders' => $orders,
        ]);
    }

    public function checkout()
    {
        $summary = $this->cartService->getCartSummary();
        if (empty($summary['items'])) {
            flash('error', __('msg.checkout_empty'));
            return $this->redirect('/products');
        }

        return $this->view('orders/checkout', [
            'title' => __('checkout.title'),
            'summary' => $summary,
            'user' => auth_user(),
        ]);
    }

    public function store(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/checkout');
        }

        $data = $request->all();
        $errors = [];

        if (empty($data['shipping_name'])) {
            $errors['shipping_name'] = __('msg.checkout_name_req');
        }
        if (empty($data['shipping_phone'])) {
            $errors['shipping_phone'] = __('msg.checkout_phone_req');
        }
        if (empty($data['shipping_address'])) {
            $errors['shipping_address'] = __('msg.checkout_addr_req');
        }

        if (!empty($errors)) {
            set_old_input($data);
            flash('errors', $errors);
            return $this->redirect('/checkout');
        }

        $user = auth_user();
        $result = $this->orderService->placeOrder((int) $user['id'], $data);

        if (!$result['ok']) {
            set_old_input($data);
            flash('error', $result['message']);
            return $this->redirect('/checkout');
        }

        clear_old_input();
        flash('success', __('msg.order_confirmed', ['num' => $result['order_number'], 'message' => $result['message']]));
        return $this->redirect('/orders/' . $result['order_id']);
    }

    public function show(Request $request, $id)
    {
        $order = Order::find((int) $id);
        $user = auth_user();

        // Make sure customers can only view their own orders
        if (!$order || (int) $order['user_id'] !== (int) $user['id']) {
            $response = new Response();
            return $response->html(view_render('errors/404', ['path' => $request->path()]), 404);
        }

        return $this->view('orders/show', [
            'title' => __('orders.order_title', ['num' => $order['order_number']]),
            'order' => $order,
            'items' => OrderItem::forOrder((int) $order['id']),
        ]);
    }
}
