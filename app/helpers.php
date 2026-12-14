<?php
declare(strict_types=1);

/**
 * helpers.php - short global functions used inside the VIEWS only.
 * They are one-line wrappers around the classes in app/core and app/models.
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Html;
use App\Core\Http;
use App\Core\View;
use App\Models\Cart;
use App\Models\OrderStatus;

function e(string|int|float|null $v): string { return Html::e($v); }
function url(string $path = ''): string { return Http::url($path); }
function money(string|int|float $v): string { return Html::money($v); }
function stars(int|float $r): string { return Html::stars($r); }
function image_src(string $i): string { return Html::imageSrc($i); }
function csrf_field(): string { return Csrf::field(); }
function customer_id(): ?int { return Auth::customerId(); }
function vendor_id(): ?int { return Auth::vendorId(); }
function admin_id(): ?int { return Auth::adminId(); }
function cart_count(): int { return (new Cart())->count(); }
function status_label(string $s, string $m = 'delivery'): string { return OrderStatus::label($s, $m); }
function status_badge(string $s, string $m = 'delivery'): string { return OrderStatus::badge($s, $m); }
function vendor_transitions(string $s, string $m): array { return OrderStatus::transitions($s, $m); }

/** One product card (used on home, shop and product pages). */
function product_card(array $p): string { return View::partial('partials/product_card', ['p' => $p]); }

/** Date-range filter form used by all three report pages. */
function report_filter_form(array $range): void { echo View::partial('partials/report_filter', ['range' => $range]); }

function nav_link(string $file, string $label, string $current, string $path = ''): string
{
    $active = $current === $file ? ' aria-current="page" class="active"' : '';
    return '<li><a href="' . e(url($path . $file)) . '"' . $active . '>' . e($label) . '</a></li>';
}
