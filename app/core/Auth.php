<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Auth - authentication and route guards for the three roles.
 * Includes a brute-force lock: 5 failed attempts block further tries for 60 seconds.
 */
final class Auth
{
    public static function attempt(string $email, string $password, string $role): ?array
    {
        if (self::locked()) {
            return null;
        }

        $users = new User();
        $user  = $users->findByEmailRole($email, $role);

        if ($user && password_verify($password, $user['password_hash'])) {
            Session::regenerate();                              // prevents session fixation
            Session::forget('login_fails', 'login_lock_until');
            $users->touchLogin((int) $user['user_id']);
            return $user;
        }

        $fails = (int) Session::get('login_fails', 0) + 1;
        Session::set('login_fails', $fails);
        if ($fails >= 5) {
            Session::set('login_lock_until', time() + 60);
            Session::set('login_fails', 0);
        }
        return null;
    }

    public static function locked(): bool
    {
        return (int) Session::get('login_lock_until', 0) > time();
    }

    public static function lockedMessage(): string
    {
        return self::locked()
            ? 'Too many failed attempts. Please wait a minute and try again.'
            : 'Incorrect email or password.';
    }

    public static function customerId(): ?int
    {
        return Session::has('user_id') ? (int) Session::get('user_id') : null;
    }

    public static function vendorId(): ?int
    {
        return Session::has('vendor_id') ? (int) Session::get('vendor_id') : null;
    }

    public static function adminId(): ?int
    {
        return Session::has('admin_id') ? (int) Session::get('admin_id') : null;
    }

    public static function requireCustomer(): int
    {
        if (self::customerId() === null) {
            Flash::add('info', 'Please log in to continue. New here? Create a free account first.');
            Session::set('after_login', Http::currentScript());
            Http::redirect('login.php');
        }
        return (int) self::customerId();
    }

    /** Every vendor page starts with this. Redirects strangers to the vendor login. */
    public static function requireVendor(): int
    {
        if (self::vendorId() === null) {
            Flash::add('error', 'Please log in as a vendor to access that page.');
            Http::redirect('vendor/login.php');
        }
        return (int) self::vendorId();
    }

    public static function requireAdmin(): int
    {
        if (self::adminId() === null) {
            Flash::add('error', 'Admin login required.');
            Http::redirect('admin/login.php');
        }
        return (int) self::adminId();
    }
}
