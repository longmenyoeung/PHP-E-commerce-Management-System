<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use App\Validators\ProductValidator;
use Exception;

/**
 * Admin ProductController
 *
 * Lets admins list, create, edit, and delete products.
 */
class ProductController extends Controller
{
    private $productService;

    public function __construct()
    {
        $this->productService = new ProductService();
    }

    public function index()
    {
        $products = Product::all(['include_inactive' => true]);

        return $this->view('admin/products/index', [
            'title' => __('admin.products.title'),
            'products' => $products,
        ], 'layouts/admin');
    }

    public function create()
    {
        return $this->view('admin/products/form', [
            'title' => __('admin.products.add_title'),
            'product' => null,
            'categories' => Category::all(),
        ], 'layouts/admin');
    }

    public function store(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/products/create');
        }

        $data = $request->all();
        $imageFile = $request->file('image');
        $errors = ProductValidator::validate($data, $imageFile);

        if (!empty($errors)) {
            set_old_input($data);
            flash('errors', $errors);
            return $this->redirect('/admin/products/create');
        }

        try {
            $this->productService->create($data, $imageFile);
            clear_old_input();
            flash('success', __('msg.prod_created'));
            return $this->redirect('/admin/products');
        } catch (Exception $e) {
            set_old_input($data);
            flash('error', __('msg.prod_create_err'));
            return $this->redirect('/admin/products/create');
        }
    }

    public function edit(Request $request, $id)
    {
        $product = Product::find((int) $id);
        if (!$product) {
            flash('error', __('msg.prod_not_found'));
            return $this->redirect('/admin/products');
        }

        return $this->view('admin/products/form', [
            'title' => __('admin.products.edit_title'),
            'product' => $product,
            'categories' => Category::all(),
        ], 'layouts/admin');
    }

    public function update(Request $request, $id)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/products/' . $id . '/edit');
        }

        $data = $request->all();
        $imageFile = $request->file('image');
        $errors = ProductValidator::validate($data, $imageFile);

        if (!empty($errors)) {
            set_old_input($data);
            flash('errors', $errors);
            return $this->redirect('/admin/products/' . $id . '/edit');
        }

        try {
            $this->productService->update((int) $id, $data, $imageFile);
            clear_old_input();
            flash('success', __('msg.prod_updated'));
            return $this->redirect('/admin/products');
        } catch (Exception $e) {
            set_old_input($data);
            flash('error', __('msg.prod_update_err'));
            return $this->redirect('/admin/products/' . $id . '/edit');
        }
    }

    public function delete(Request $request, $id)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/products');
        }

        try {
            $this->productService->delete((int) $id);
            flash('success', __('msg.prod_deleted'));
        } catch (Exception $e) {
            flash('error', __('msg.prod_delete_err'));
        }

        return $this->redirect('/admin/products');
    }
}
