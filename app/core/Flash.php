<?php
declare(strict_types=1);

namespace App\Core;

/** Flash - one-request status messages kept in the session. */
final class Flash
{
    public static function add(string $type, string $message): void
    {
        $all = Session::get('flash', []);
        $all[] = ['type' => $type, 'message' => $message];
        Session::set('flash', $all);
    }

    public static function pull(): array
    {
        return Session::pull('flash', []);
    }
}
