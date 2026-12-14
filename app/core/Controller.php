<?php
declare(strict_types=1);

namespace App\Core;

/** Controller - base class: rendering, redirects and flash helpers shared by all controllers. */
abstract class Controller
{
    protected string $area = 'customer';

    protected function render(string $template, array $data, string $title, int $status = 200): void
    {
        View::render($template, $data, $title, $this->area, $status);
    }

    protected function redirect(string $path): never
    {
        Http::redirect($path);
    }

    protected function flash(string $type, string $message): void
    {
        Flash::add($type, $message);
    }

    protected function isPost(): bool
    {
        return Http::isPost();
    }

    /** Every POST handler starts with this. */
    protected function guardPost(): void
    {
        Csrf::verify();
    }

    protected function post(string $key, int $max = 255): string
    {
        return Http::post($key, $max);
    }
}
