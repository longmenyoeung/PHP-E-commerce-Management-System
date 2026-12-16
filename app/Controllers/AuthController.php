<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AuthService;
use App\Validators\AuthValidator;

/**
 * AuthController
 *
 * Shows login/register forms and handles signing users in and out.
 */
class AuthController extends Controller
{
    private $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function showLogin()
    {
        return $this->view('auth/login', ['title' => __('auth.sign_in_title')]);
    }

    public function login(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/login');
        }

        $data = $request->all();
        $errors = AuthValidator::validateLogin($data);

        if (!empty($errors)) {
            set_old_input($data);
            flash('errors', $errors);
            return $this->redirect('/login');
        }

        $result = $this->authService->attemptLogin($data['email'], $data['password']);
        if (!$result['ok']) {
            set_old_input($data);
            flash('auth_error', $result['message']);
            return $this->redirect('/login');
        }

        clear_old_input();
        flash('success', __('msg.welcome_back_user', ['name' => $result['user']['name']]));

        // Send admins to /admin and regular customers to home /
        if ($result['user']['role'] === 'admin') {
            return $this->redirect('/admin');
        }
        return $this->redirect('/');
    }

    public function showRegister()
    {
        return $this->view('auth/register', ['title' => __('auth.create_title')]);
    }

    public function register(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/register');
        }

        $data = $request->all();
        $errors = AuthValidator::validateRegister($data);

        if (!empty($errors)) {
            set_old_input($data);
            flash('errors', $errors);
            return $this->redirect('/register');
        }

        $result = $this->authService->register($data);
        if (!$result['ok']) {
            set_old_input($data);
            flash('errors', $result['errors']);
            return $this->redirect('/register');
        }

        clear_old_input();
        flash('success', __('msg.account_created'));
        return $this->redirect('/');
    }

    public function logout(Request $request)
    {
        if (!$this->checkCsrf($request)) {
            return $this->redirect('/');
        }

        $this->authService->logout();
        flash('success', __('msg.signed_out'));
        return $this->redirect('/');
    }
}
