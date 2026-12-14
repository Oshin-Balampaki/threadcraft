<?php
declare(strict_types=1);

/**
 * PSR-4 style autoloader:
 *   App\Core\Foo                 -> app/core/Foo.php
 *   App\Models\Foo               -> app/models/Foo.php
 *   App\Controllers\Vendor\Foo   -> app/controllers/Vendor/Foo.php
 */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $parts = explode('\\', substr($class, 4));
    $parts[0] = strtolower($parts[0]);
    $file = __DIR__ . '/' . implode('/', $parts) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
