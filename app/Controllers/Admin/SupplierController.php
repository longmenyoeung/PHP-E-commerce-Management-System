<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Supplier;

class SupplierController extends Controller
{
    public function index(): Response
    {
        return $this->view('admin/suppliers/index', [
            'title' => __('admin.suppliers'),
            'suppliers' => Supplier::all(),
        ], 'layouts/admin');
    }

    public function store(Request $request): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/suppliers');
        }

        $data = $request->all();
        if (empty($data['name']) || strlen($data['name']) < 2) {
            flash('error', __('msg.sup_name_min'));
            return $this->redirect('/admin/suppliers');
        }

        Supplier::create([
            'name' => $data['name'],
            'contact_name' => $data['contact_name'] ?? '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'address' => $data['address'] ?? '',
            'notes' => $data['notes'] ?? '',
            'is_active' => 1,
        ]);

        flash('success', __('msg.sup_added'));
        return $this->redirect('/admin/suppliers');
    }

    public function update(Request $request, string $id): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/suppliers');
        }

        $existing = Supplier::find((int) $id);
        if (!$existing) {
            flash('error', __('msg.sup_not_found'));
            return $this->redirect('/admin/suppliers');
        }

        $data = $request->all();
        if (empty($data['name']) || strlen($data['name']) < 2) {
            flash('error', __('msg.sup_name_min'));
            return $this->redirect('/admin/suppliers');
        }

        Supplier::update((int) $id, [
            'name' => $data['name'],
            'contact_name' => $data['contact_name'] ?? '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'address' => $data['address'] ?? '',
            'notes' => $data['notes'] ?? '',
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);

        flash('success', __('msg.sup_updated'));
        return $this->redirect('/admin/suppliers');
    }

    public function delete(Request $request, string $id): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/suppliers');
        }

        Supplier::delete((int) $id);
        flash('success', __('msg.sup_deleted'));
        return $this->redirect('/admin/suppliers');
    }
}
