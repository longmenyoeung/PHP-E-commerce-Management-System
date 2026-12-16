<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Category;
use Exception;

/**
 * Admin CategoryController
 *
 * Lets admins view, add, rename, and delete product categories.
 */
class CategoryController extends Controller
{
    public function index()
    {
        return $this->view('admin/categories/index', [
            'title' => __('admin.categories.title'),
            'categories' => Category::all(),
        ], 'layouts/admin');
    }

    public function store(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/categories');
        }

        $name = (string) $request->input('name', '');
        $description = (string) $request->input('description', '');

        if (strlen($name) < 2) {
            flash('error', __('msg.cat_min'));
            return $this->redirect('/admin/categories');
        }

        try {
            Category::create([
                'name' => $name,
                'slug' => slugify($name),
                'description' => $description,
            ]);
            flash('success', __('msg.cat_created'));
        } catch (Exception $e) {
            flash('error', __('msg.cat_exists'));
        }

        return $this->redirect('/admin/categories');
    }

    public function update(Request $request, $id)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/categories');
        }

        $name = (string) $request->input('name', '');
        $description = (string) $request->input('description', '');

        if (strlen($name) < 2) {
            flash('error', __('msg.cat_min'));
            return $this->redirect('/admin/categories');
        }

        Category::update((int) $id, [
            'name' => $name,
            'slug' => slugify($name),
            'description' => $description,
        ]);

        flash('success', __('msg.cat_updated'));
        return $this->redirect('/admin/categories');
    }

    public function delete(Request $request, $id)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/categories');
        }

        try {
            Category::delete((int) $id);
            flash('success', __('msg.cat_deleted'));
        } catch (Exception $e) {
            flash('error', __('msg.cat_in_use'));
        }

        return $this->redirect('/admin/categories');
    }
}
