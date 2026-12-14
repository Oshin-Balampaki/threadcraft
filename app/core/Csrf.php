<?php
declare(strict_types=1);

namespace App\Core;

/** Csrf - synchroniser-token protection for every POST form. */
final class Csrf
{
    public static function token(): string
    {
        if (!Session::get('csrf')) {
            Session::set('csrf', bin2hex(random_bytes(32)));
        }
        return (string) Session::get('csrf');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . Html::e(self::token()) . '">';
    }

    public static function verify(): void
    {
        $sent = $_POST['csrf'] ?? '';
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            http_response_code(400);
            exit('Invalid or missing security token. Please go back, refresh the page and try again.');
        }
    }
}
