<?php

/**
 * Language Class
 *
 * Handles English ('en') and Khmer ('km') localization using lang/*.php files.
 */
class Language
{
    private static array $dictionaries = [];

    public static function current(): string
    {
        $allowed = ['en', 'km'];
        $locale = $_SESSION['locale'] ?? ($_COOKIE['locale'] ?? 'en');
        return in_array($locale, $allowed, true) ? $locale : 'en';
    }

    public static function set(string $locale): void
    {
        $allowed = ['en', 'km'];
        $target = in_array($locale, $allowed, true) ? $locale : 'en';
        $_SESSION['locale'] = $target;

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie('locale', $target, [
                'expires' => time() + (86400 * 365),
                'path' => '/',
                'secure' => isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    public static function get(string $key, array $replace = []): string
    {
        $locale = self::current();
        foreach ([$locale, 'en'] as $lang) {
            if (!isset(self::$dictionaries[$lang])) {
                $path = rootPath("lang/{$lang}.php");
                self::$dictionaries[$lang] = file_exists($path) ? (require $path) : [];
            }
        }

        $text = self::$dictionaries[$locale][$key] ?? self::$dictionaries['en'][$key] ?? $key;
        foreach ($replace as $name => $val) {
            $text = str_replace(':' . $name, (string) $val, $text);
        }

        return $text;
    }

    public static function status(string $status): string
    {
        $norm = strtolower(trim($status));
        $key = 'status.' . $norm;
        $translated = self::get($key);
        return $translated !== $key ? $translated : ucfirst($status);
    }
}
