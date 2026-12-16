<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\StockService;

class StockController extends Controller
{
    private $stockService;

    public function __construct()
    {
        $this->stockService = new StockService();
    }

    public function index(Request $request): Response
    {
        $filters = [
            'type' => (string) $request->query('type', 'all'),
            'product_id' => (string) $request->query('product_id', ''),
            'supplier_id' => (string) $request->query('supplier_id', ''),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];

        return $this->view('admin/stock/index', [
            'title' => __('admin.stock'),
            'movements' => StockMovement::all($filters),
            'summary' => StockMovement::summary($filters),
            'products' => Product::all(['include_inactive' => true]),
            'suppliers' => Supplier::active(),
            'manualTypes' => [
                'purchase' => __('stock.type_purchase'),
                'adjustment_in' => __('stock.type_adjustment_in'),
                'adjustment_out' => __('stock.type_adjustment_out'),
                'return_in' => __('stock.type_return_in'),
            ],
            'filters' => $filters,
        ], 'layouts/admin');
    }

    public function store(Request $request): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/stock');
        }

        $result = $this->stockService->recordMovement(
            $request->all(),
            auth_user()['id'] ?? null
        );

        flash($result['ok'] ? 'success' : 'error', $result['message']);
        return $this->redirect('/admin/stock');
    }
}
