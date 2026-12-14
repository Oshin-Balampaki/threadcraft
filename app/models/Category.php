<?php
declare(strict_types=1);

namespace App\Models;

/** Category - table `categories`. */
final class Category extends Model
{
    public function all(): array
    {
        return $this->rows('SELECT category_id, name FROM categories ORDER BY name');
    }
}
