<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

class UserController extends Controller
{
    public function index(): Response
    {
        return $this->view('admin/users/index', [
            'title' => __('admin.users.title'),
            'users' => User::all(),
        ], 'layouts/admin');
    }

    public function update(Request $request, string $id): Response
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/admin/users');
        }

        $targetId = (int) $id;
        $currentUser = auth_user();

        if ($targetId === (int) $currentUser['id']) {
            flash('error', __('msg.user_self_protect'));
            return $this->redirect('/admin/users');
        }

        $role = $request->input('role') === 'admin' ? 'admin' : 'customer';
        $isActive = (int) $request->input('is_active', 1) === 1 ? 1 : 0;

        User::updateRoleAndStatus($targetId, $role, $isActive);
        flash('success', __('msg.user_updated'));

        return $this->redirect('/admin/users');
    }
}
