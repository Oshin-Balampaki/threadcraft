<?php
declare(strict_types=1);

namespace App\Core;

/**
 * View - renders a template inside the shared layout (header + footer).
 * $area is 'customer', 'vendor' or 'admin' and decides the navigation.
 */
final class View
{
    public static function render(string $template, array $data = [], string $title = 'ThreadCraft', string $area = 'customer', int $status = 200): void
    {
        if ($status !== 200) {
            http_response_code($status);
        }
        self::include(dirname(__DIR__) . '/views/' . $template . '.php', $data, $title, $area);
    }

    private static function include(string $file, array $data, string $pageTitle, string $area): void
    {
        extract($data, EXTR_SKIP);
        $views = dirname(__DIR__) . '/views/';
        require $views . 'layout/header.php';
        require $file;
        require $views . 'layout/footer.php';
    }

    /** Render a partial and return it as a string. */
    public static function partial(string $template, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require dirname(__DIR__) . '/views/' . $template . '.php';
        return (string) ob_get_clean();
    }
}
