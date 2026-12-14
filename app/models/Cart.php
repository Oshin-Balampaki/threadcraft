<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Session;

/** Cart - the shopping cart, kept in the session as [product_id => quantity]. */
final class Cart extends Model
{
    public function items(): array
    {
        return Session::get('cart', []);
    }

    public function count(): int
    {
        return (int) array_sum($this->items());
    }

    public function clear(): void
    {
        Session::set('cart', []);
    }

    /** Returns the product title when added, or null when it is unavailable. */
    public function add(int $productId, int $qty): ?string
    {
        $p = (new Product())->availability($productId);
        if (!$p || (int) $p['stock'] < 1) {
            return null;
        }
        $cart = $this->items();
        $cart[$productId] = min((int) $p['stock'], ($cart[$productId] ?? 0) + max(1, $qty));
        Session::set('cart', $cart);
        return (string) $p['title'];
    }

    public function remove(int $productId): void
    {
        $cart = $this->items();
        unset($cart[$productId]);
        Session::set('cart', $cart);
    }

    /** @param array<int|string,mixed> $quantities [product_id => qty]; 0 removes the line */
    public function update(array $quantities): void
    {
        $cart  = $this->items();
        $stock = [];
        foreach ($this->lines() as $line) {
            $stock[$line['product_id']] = (int) $line['stock'];
        }
        foreach ($quantities as $pid => $q) {
            $pid = (int) $pid;
            $q   = (int) $q;
            if ($q <= 0) {
                unset($cart[$pid]);
            } elseif (isset($stock[$pid])) {
                $cart[$pid] = min($q, $stock[$pid]);
            }
        }
        Session::set('cart', $cart);
    }

    /** Cart lines loaded from the database; quantity is capped at the current stock. */
    public function lines(): array
    {
        $cart = $this->items();
        if (!$cart) {
            return [];
        }
        $lines = [];
        foreach ((new Product())->forCart(array_map('intval', array_keys($cart))) as $row) {
            $row['qty'] = min((int) $cart[$row['product_id']], (int) $row['stock']);
            if ($row['qty'] > 0) {
                $row['line_total'] = round($row['qty'] * (float) $row['price'], 2);
                $lines[] = $row;
            }
        }
        return $lines;
    }

    public static function total(array $lines): float
    {
        return round(array_sum(array_column($lines, 'line_total')), 2);
    }
}
