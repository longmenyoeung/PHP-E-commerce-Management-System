<?php

/**
 * Auth Class
 *
 * Handles authentication, brute-force throttling, registration validation,
 * hardened session lifecycle, and live database role/status guards.
 */
class Auth
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 900;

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
        if (!self::syncSessionAccount()) {
            setFlash('error', lang('msg.auth_required'));
            redirectTo('/login');
            return false;
        }
        return true;
    }

    public static function requireAdmin(): bool
    {
        if (!self::syncSessionAccount()) {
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

    public static function checkActiveAdmin(): bool
    {
        return self::syncSessionAccount() && self::isAdmin();
    }

    public static function validateLogin(array $data): array
    {
        $errors = [];
        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '' || strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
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
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = lang('msg.val_name_min');
        }
        if ($email === '' || strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = lang('msg.val_email');
        }
        if ($password === '' || strlen($password) < 6 || strlen($password) > 128) {
            $errors['password'] = lang('msg.val_password_min');
        }
        if ($password !== (string) ($data['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = lang('msg.val_password_match');
        }
        return $errors;
    }

    public function attemptLogin(string $email, string $password): array
    {
        $normalizedEmail = strtolower(trim($email));
        $remainingWait = $this->getRemainingLockoutSeconds($normalizedEmail);
        if ($remainingWait > 0) {
            $minutes = (int) ceil($remainingWait / 60);
            return ['ok' => false, 'message' => lang('msg.login_throttled', ['minutes' => max(1, $minutes)])];
        }

        $user = User::findByEmail($normalizedEmail);

        if (!$user || !password_verify($password, $user['password'])) {
            $this->recordFailedAttempt($normalizedEmail);
            writeLog('Failed login attempt for email: ' . $normalizedEmail . ' from IP ' . $this->clientIp(), 'WARN');
            return ['ok' => false, 'message' => lang('msg.invalid_credentials')];
        }

        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'message' => lang('msg.account_disabled')];
        }

        $this->clearFailedAttempts($normalizedEmail);

        $guestSessionId = session_id();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($_SESSION['_csrf_token']);
        self::storeSession($user);

        (new Cart())->mergeGuestCart((int) $user['id'], $guestSessionId);

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    public function register(array $data): array
    {
        $normalizedEmail = strtolower(trim((string) $data['email']));
        if (User::findByEmail($normalizedEmail)) {
            return ['ok' => false, 'errors' => ['email' => lang('msg.email_taken')]];
        }

        $userId = User::create([
            'name' => mb_substr(trim((string) $data['name']), 0, 120),
            'email' => $normalizedEmail,
            'password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role' => 'customer',
            'phone' => isset($data['phone']) && $data['phone'] !== '' ? mb_substr(trim((string) $data['phone']), 0, 30) : null,
            'address' => isset($data['address']) && $data['address'] !== '' ? mb_substr(trim((string) $data['address']), 0, 1000) : null,
        ]);

        $user = User::find($userId);
        $guestSessionId = session_id();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($_SESSION['_csrf_token']);
        self::storeSession($user);
        (new Cart())->mergeGuestCart($userId, $guestSessionId);

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    public function logout(): void
    {
        unset($_SESSION['user'], $_SESSION['_csrf_token'], $_SESSION['_old']);
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Verifies against the database that the logged-in user still exists and is active,
     * and refreshes role/profile in the session so demotions/disables take effect immediately.
     */
    private static function syncSessionAccount(): bool
    {
        $sessionUser = self::user();
        if ($sessionUser === null || empty($sessionUser['id'])) {
            return false;
        }

        $freshUser = User::find((int) $sessionUser['id']);
        if (!$freshUser || (int) $freshUser['is_active'] !== 1) {
            unset($_SESSION['user'], $_SESSION['_csrf_token']);
            return false;
        }

        self::storeSession($freshUser);
        return true;
    }

    private static function storeSession(array $user): void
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

    private function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    private function throttleFilePath(string $email): string
    {
        $dir = rootPath('storage/cache/login_attempts');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $key = hash('sha256', $this->clientIp() . '|' . $email);
        return $dir . DIRECTORY_SEPARATOR . $key . '.json';
    }

    private function getRemainingLockoutSeconds(string $email): int
    {
        $file = $this->throttleFilePath($email);
        if (!file_exists($file)) {
            return 0;
        }
        $raw = @file_get_contents($file);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            return 0;
        }
        $resetAt = (int) ($data['reset_at'] ?? 0);
        if ($resetAt <= time()) {
            @unlink($file);
            return 0;
        }
        if ((int) ($data['count'] ?? 0) >= self::MAX_LOGIN_ATTEMPTS) {
            return $resetAt - time();
        }
        return 0;
    }

    private function recordFailedAttempt(string $email): void
    {
        $file = $this->throttleFilePath($email);
        $now = time();
        $data = ['count' => 0, 'reset_at' => $now + self::LOCKOUT_SECONDS];

        if (file_exists($file)) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded) && (int) ($decoded['reset_at'] ?? 0) > $now) {
                $data = $decoded;
            }
        }

        $data['count'] = (int) ($data['count'] ?? 0) + 1;
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }

    private function clearFailedAttempts(string $email): void
    {
        $file = $this->throttleFilePath($email);
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}
