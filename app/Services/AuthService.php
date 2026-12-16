<?php

namespace App\Services;

use App\Models\User;

/**
 * AuthService
 *
 * Handles user login, registration, session storage, and logout.
 */
class AuthService
{
    private $cartService;

    public function __construct()
    {
        $this->cartService = new CartService();
    }

    // Check email + password and log the user in
    public function attemptLogin($email, $password)
    {
        // Step 1: Look up user by email
        $user = User::findByEmail($email);

        // Step 2: Check password hash using PHP's built-in password_verify()
        if (!$user || !password_verify($password, $user['password'])) {
            return [
                'ok' => false,
                'message' => __('msg.invalid_credentials'),
            ];
        }

        // Step 3: Make sure account is active
        if ((int) $user['is_active'] !== 1) {
            return [
                'ok' => false,
                'message' => __('msg.account_disabled'),
            ];
        }

        // Step 4: Save guest session ID before regenerating session ID (security best practice)
        $guestSessionId = session_id();
        session_regenerate_id(true);
        $this->storeUserInSession($user);

        // Step 5: Move any items the guest added to their cart before logging in
        $this->cartService->mergeGuestCart((int) $user['id'], $guestSessionId);

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    // Create a new customer account and log them in
    public function register($data)
    {
        if (User::findByEmail($data['email'])) {
            return ['ok' => false, 'errors' => ['email' => __('msg.email_taken')]];
        }

        // Hash the password before saving to MySQL (never store plain-text passwords!)
        $userId = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => 'customer',
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        $user = User::find($userId);
        $guestSessionId = session_id();
        session_regenerate_id(true);
        $this->storeUserInSession($user);
        $this->cartService->mergeGuestCart($userId, $guestSessionId);

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    // Remove the user from $_SESSION
    public function logout()
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    private function storeUserInSession($user)
    {
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'phone' => $user['phone'] ?? '',
            'address' => $user['address'] ?? '',
        ];
    }
}
