<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Expense;
use App\Models\Supplier;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'category' => (string) $request->query('category', 'all'),
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ];

        return $this->view('admin/expenses/index', [
            'title' => __('admin.expenses'),
            'expenses' => Expense::all($filters),
            'totalExpense' => Expense::total($filters),
            'categories' => Expense::CATEGORIES,
            'suppliers' => Supplier::active(),
            'filters' => $filters,
        ], 'layouts/admin');
    }

    public function store(Request $request): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/expenses');
        }

        $data = $request->all();
        if (empty($data['title']) || strlen($data['title']) < 2) {
            flash('error', __('msg.exp_title_min'));
            return $this->redirect('/admin/expenses');
        }
        if (!isset($data['amount']) || !is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
            flash('error', __('msg.exp_amount_pos'));
            return $this->redirect('/admin/expenses');
        }
        $date = (string) ($data['expense_date'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            flash('error', __('msg.exp_date_invalid'));
            return $this->redirect('/admin/expenses');
        }

        $category = in_array($data['category'] ?? '', Expense::CATEGORIES, true)
            ? $data['category']
            : 'Other';

        Expense::create([
            'supplier_id' => $data['supplier_id'] ?? null,
            'user_id' => auth_user()['id'] ?? null,
            'category' => $category,
            'title' => $data['title'],
            'amount' => (float) $data['amount'],
            'expense_date' => $date,
            'reference' => $data['reference'] ?? '',
            'notes' => $data['notes'] ?? '',
        ]);

        flash('success', __('msg.exp_recorded'));
        return $this->redirect('/admin/expenses');
    }

    public function delete(Request $request, string $id): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/expenses');
        }

        Expense::delete((int) $id);
        flash('success', __('msg.exp_deleted'));
        return $this->redirect('/admin/expenses');
    }
}
