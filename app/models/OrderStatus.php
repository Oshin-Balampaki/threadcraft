<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Html;

/** OrderStatus - the order life cycle: labels, badges and the transitions a vendor may make. */
final class OrderStatus
{
    /** A "confirmed sale" = an order the vendor has accepted (used by vendor + admin reports). */
    public const SALE_SQL = "('accepted','ready','shipped','delivered')";

    public const ALL = ['pending', 'accepted', 'ready', 'shipped', 'delivered', 'discarded'];

    public static function label(string $status, string $method = 'delivery'): string
    {
        return match ($status) {
            'pending'   => 'Awaiting vendor',
            'accepted'  => 'Vendor accepted',
            'discarded' => 'Discarded by vendor',
            'ready'     => $method === 'collection' ? 'Ready for collection' : 'Ready for delivery',
            'shipped'   => 'Shipped',
            'delivered' => $method === 'collection' ? 'Collected' : 'Delivered',
            default     => ucfirst($status),
        };
    }

    public static function badge(string $status, string $method = 'delivery'): string
    {
        return '<span class="badge badge-' . Html::e($status) . '">' . Html::e(self::label($status, $method)) . '</span>';
    }

    /** Allowed vendor actions for an order: [new status => button label]. */
    public static function transitions(string $status, string $method): array
    {
        return match ($status) {
            'pending'  => ['accepted'  => 'Accept', 'discarded' => 'Discard'],
            'accepted' => ['ready'     => 'Mark ready'],
            'ready'    => $method === 'collection'
                            ? ['delivered' => 'Mark collected']
                            : ['shipped'   => 'Mark shipped'],
            'shipped'  => ['delivered' => 'Mark delivered'],
            default    => [],
        };
    }

    /** Steps shown on the customer's progress tracker. */
    public static function steps(string $method): array
    {
        return $method === 'collection'
            ? ['pending', 'accepted', 'ready', 'delivered']
            : ['pending', 'accepted', 'ready', 'shipped', 'delivered'];
    }
}
