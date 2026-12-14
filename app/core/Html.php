<?php
declare(strict_types=1);

namespace App\Core;

/** Html - output escaping and display formatting used by the views. */
final class Html
{
    /** Escape output (XSS protection). */
    public static function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function money(string|int|float $amount): string
    {
        return 'Rs. ' . number_format((float) $amount, 2);
    }

    public static function stars(int|float $rating): string
    {
        $full = (int) round($rating);
        return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
    }

    public static function imageSrc(string $image): string
    {
        return preg_match('#^https?://#i', $image) ? $image : Http::url($image);
    }
}
