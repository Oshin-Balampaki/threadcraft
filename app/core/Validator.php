<?php
declare(strict_types=1);

namespace App\Core;

/** Validator - reusable server-side validation rules. */
final class Validator
{
    public static function password(string $pw): bool
    {
        return strlen($pw) >= 8 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw);
    }

    public static function phone(string $phone): bool
    {
        return (bool) preg_match('/^[0-9+\-\s]{7,20}$/', $phone);
    }

    public static function email(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    public static function minLength(string $value, int $min): bool
    {
        return mb_strlen($value) >= $min;
    }
}
