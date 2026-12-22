<?php

/**
 * Auth Class
 *
 * Handles authentication, registration, input validation, sessions, and page access guards.
 */
class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    public static function requireGuest(): bool
    {
        if (self::check()) {
            redirectTo(self::isAdmin() ? '/admin' : '/');
            return false;
        }
        return true;
    }

    public static function requireLogin(): bool
    {
        if (!self::check()) {
            setFlash('error', lang('msg.auth_required'));
            redirectTo('/login');
            return false;
        }
        return true;
    }

    public static function requireAdmin(): bool
    {
        if (!self::check()) {
            setFlash('error', lang('msg.admin_required'));
            redirectTo('/login');
            return false;
        }
        if (!self::isAdmin()) {
            http_response_code(403);
            renderPage('403', ['title' => '403'], 'app');
            return false;
        }
        return true;
    }

    public static function validateLogin(array $data): array
    {
        $errors = [];
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = lang('msg.val_email');
        }
        if (empty($data['password'])) {
            $errors['password'] = lang('msg.val_password_required');
        }
        return $errors;
    }

    public static function validateRegister(array $data): array
    {
        $errors = [];
        if (empty($data['name']) || strlen($data['name']) < 2) {
            $errors['name'] = lang('msg.val_name_min');
        }
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = lang('msg.val_email');
        }
        if (empty($data['password']) || strlen($data['password']) < 6) {
            $errors['password'] = lang('msg.val_password_min');
        }
        if (($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = lang('msg.val_password_match');
        }
        return $errors;
    }

    public function attemptLogin(string $email, string $password): array
    {
        $user = User::findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            return ['ok' => false, 'message' => lang('msg.invalid_credentials')];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'message' => lang('msg.account_disabled')];
        }

        $guestSessionId = session_id();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $this->storeSession($user);

        (new Cart())->mergeGuestCart((int) $user['id'], $guestSessionId);

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    public function register(array $data): array
    {
        if (User::findByEmail($data['email'])) {
            return ['ok' => false, 'errors' => ['email' => lang('msg.email_taken')]];
        }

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
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $this->storeSession($user);
        (new Cart())->mergeGuestCart($userId, $guestSessionId);

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    public function logout(): void
    {
        unset($_SESSION['user']);
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    private function storeSession(array $user): void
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
