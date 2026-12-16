<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Order;
use App\Models\OrderItem;

class OrderController extends Controller
{
    public function index(): Response
    {
        return $this->view('admin/orders/index', [
            'title' => __('admin.orders.title'),
            'orders' => Order::all(),
        ], 'layouts/admin');
    }

    public function show(Request $request, string $id): Response
    {
        $order = Order::find((int) $id);
        if (!$order) {
            flash('error', __('msg.order_not_found'));
            return $this->redirect('/admin/orders');
        }

        return $this->view('admin/orders/show', [
            'title' => __('orders.order_title', ['num' => $order['order_number']]),
            'order' => $order,
            'items' => OrderItem::forOrder((int) $order['id']),
        ], 'layouts/admin');
    }

    public function updateStatus(Request $request, string $id): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect("/admin/orders/{$id}");
        }

        $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        $allowedPayment = ['unpaid', 'paid', 'refunded'];

        $status = (string) $request->input('status', 'pending');
        $paymentStatus = (string) $request->input('payment_status', 'unpaid');

        if (!in_array($status, $allowedStatuses, true) || !in_array($paymentStatus, $allowedPayment, true)) {
            flash('error', __('msg.order_status_invalid'));
            return $this->redirect("/admin/orders/{$id}");
        }

        Order::updateStatus((int) $id, $status, $paymentStatus);
        flash('success', __('msg.order_status_updated'));

        return $this->redirect("/admin/orders/{$id}");
    }
}
