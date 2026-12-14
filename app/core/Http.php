<?php
declare(strict_types=1);

namespace App\Core;

/** Http - URL building, redirects and request input helpers. */
final class Http
{
    private static ?string $base = null;

    /** Works from /, /threadcraft/ (XAMPP htdocs) and from the vendor/ or admin/ folders. */
    public static function base(): string
    {
        if (self::$base === null) {
            $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            self::$base = (string) preg_replace('#/(vendor|admin)$#', '', $dir);
        }
        return self::$base;
    }

    public static function url(string $path = ''): string
    {
        return self::base() . '/' . ltrim($path, '/');
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Trimmed, length-limited string from $_POST. */
    public static function post(string $key, int $max = 255): string
    {
        $v = $_POST[$key] ?? '';
        return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
    }

    public static function currentScript(): string
    {
        return basename($_SERVER['SCRIPT_NAME'] ?? '');
    }
}
