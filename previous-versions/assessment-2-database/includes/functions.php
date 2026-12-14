<?php
/**
 * functions.php - shared helpers: sessions, CSRF, flash messages,
 * authentication guards, cart, formatting and report date ranges.
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Kathmandu');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/db.php';

// A "confirmed sale" = an order the vendor has accepted (used by vendor + admin reports).
const SALE_STATUSES = "('accepted','ready','shipped','delivered')";

/* ---------- URL helpers ---------- */

// Works from /, /threadcraft/ (XAMPP htdocs) and from the vendor/ or admin/ folders.
$tcDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
define('BASE_URL', (string) preg_replace('#/(vendor|admin)$#', '', $tcDir));

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Escape output (XSS protection). */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(string|int|float $amount): string
{
    return 'Rs. ' . number_format((float) $amount, 2);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- Flash messages (PHP SESSION status messages) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- CSRF protection ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or missing security token. Please go back, refresh the page and try again.');
    }
}

/* ---------- Input helpers ---------- */

function post_str(string $key, int $max = 255): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function valid_password(string $pw): bool
{
    return strlen($pw) >= 8 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw);
}

/* ---------- Authentication ---------- */

/**
 * Check credentials for a given role. Includes a simple brute-force lock:
 * 5 failed attempts block further tries for 60 seconds.
 */
function authenticate(string $email, string $password, string $role): ?array
{
    if (($_SESSION['login_lock_until'] ?? 0) > time()) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND role = ?');
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);                     // prevents session fixation
        unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
        db()->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')
            ->execute([$user['user_id']]);
        return $user;
    }

    $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
    if ($_SESSION['login_fails'] >= 5) {
        $_SESSION['login_lock_until'] = time() + 60;
        $_SESSION['login_fails'] = 0;
    }
    return null;
}

function login_locked(): bool
{
    return ($_SESSION['login_lock_until'] ?? 0) > time();
}

function customer_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function vendor_id(): ?int
{
    return isset($_SESSION['vendor_id']) ? (int) $_SESSION['vendor_id'] : null;
}

function admin_id(): ?int
{
    return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
}

function require_customer_login(): int
{
    if (customer_id() === null) {
        flash('info', 'Please log in to continue. New here? Create a free account first.');
        $_SESSION['after_login'] = basename($_SERVER['SCRIPT_NAME']);
        redirect('login.php');
    }
    return customer_id();
}

/** Every vendor page starts with this. Redirects strangers to the vendor login. */
function require_vendor_login(): int
{
    if (vendor_id() === null) {
        flash('error', 'Please log in as a vendor to access that page.');
        redirect('vendor/login.php');
    }
    return vendor_id();
}

function require_admin_login(): int
{
    if (admin_id() === null) {
        flash('error', 'Admin login required.');
        redirect('admin/login.php');
    }
    return admin_id();
}

/* ---------- Shopping cart (stored in $_SESSION) ---------- */

function cart_items(): array
{
    return $_SESSION['cart'] ?? [];      // [product_id => quantity]
}

function cart_count(): int
{
    return (int) array_sum(cart_items());
}

/**
 * Loads the cart lines from the database. Prices ALWAYS come from the DB
 * (never from the browser), and quantity is capped at the current stock.
 */
function load_cart(): array
{
    $cart = cart_items();
    if (!$cart) {
        return [];
    }
    $ids = array_map('intval', array_keys($cart));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT p.product_id, p.vendor_id, p.title, p.price, p.stock, p.image_url, v.business_name
         FROM products p
         JOIN vendors v ON v.vendor_id = p.vendor_id
         WHERE p.product_id IN ($in) AND p.status = 'active' AND v.status = 'active'"
    );
    $stmt->execute($ids);

    $lines = [];
    foreach ($stmt->fetchAll() as $row) {
        $row['qty'] = min((int) $cart[$row['product_id']], (int) $row['stock']);
        if ($row['qty'] > 0) {
            $row['line_total'] = round($row['qty'] * (float) $row['price'], 2);
            $lines[] = $row;
        }
    }
    return $lines;
}

/* ---------- Order status helpers ---------- */

function status_label(string $status, string $method = 'delivery'): string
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

function status_badge(string $status, string $method = 'delivery'): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(status_label($status, $method)) . '</span>';
}

/** Allowed vendor actions for an order: [action => [new status, button label]]. */
function vendor_transitions(string $status, string $method): array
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

/* ---------- Product helpers ---------- */

function image_src(string $image): string
{
    return preg_match('#^https?://#i', $image) ? $image : url($image);
}

function stars(int|float $rating): string
{
    $full = (int) round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

/** Renders one product card (used on home, shop and search pages). */
function product_card(array $p): string
{
    $out  = '<article class="card product-card">';
    $out .= '<a href="' . e(url('product.php?id=' . $p['product_id'])) . '" class="card-img">';
    $out .= '<img src="' . e(image_src($p['image_url'])) . '" alt="' . e($p['title']) . ', ' . e($p['category']) . ' by ' . e($p['business_name']) . '" loading="lazy">';
    $out .= '</a><div class="card-body">';
    $out .= '<span class="eyebrow">' . e($p['category']) . '</span>';
    $out .= '<h3><a href="' . e(url('product.php?id=' . $p['product_id'])) . '">' . e($p['title']) . '</a></h3>';
    $out .= '<p class="muted small">by ' . e($p['business_name']) . '</p>';
    $out .= '<p class="price">' . e(money($p['price'])) . '</p>';
    if ((int) $p['stock'] > 0) {
        $out .= '<form method="post" action="' . e(url('cart.php')) . '">' . csrf_field();
        $out .= '<input type="hidden" name="action" value="add">';
        $out .= '<input type="hidden" name="product_id" value="' . (int) $p['product_id'] . '">';
        $out .= '<input type="hidden" name="qty" value="1">';
        $out .= '<button class="btn btn-block" type="submit">Add to cart</button></form>';
    } else {
        $out .= '<p class="badge badge-discarded">Out of stock</p>';
    }
    return $out . '</div></article>';
}

/* ---------- Report date ranges (daily / weekly / monthly / custom) ---------- */

/**
 * Reads ?range=daily|weekly|monthly|custom&from=&to= and returns
 * ['type','label','from','to','to_exclusive','from_date','to_date'].
 * Queries use:  created_at >= from AND created_at < to_exclusive
 */
function report_range(): array
{
    $type  = $_GET['range'] ?? 'monthly';
    $today = new DateTimeImmutable('today');

    switch ($type) {
        case 'daily':
            $from = $today;
            $to   = $today;
            $label = 'Today';
            break;
        case 'weekly':
            $from = $today->modify('-6 days');
            $to   = $today;
            $label = 'Last 7 days';
            break;
        case 'custom':
            $f = DateTimeImmutable::createFromFormat('Y-m-d', (string) ($_GET['from'] ?? ''));
            $t = DateTimeImmutable::createFromFormat('Y-m-d', (string) ($_GET['to'] ?? ''));
            $from = $f ?: $today->modify('-29 days');
            $to   = $t ?: $today;
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $label = 'Custom range';
            break;
        default:
            $type  = 'monthly';
            $from  = $today->modify('-29 days');
            $to    = $today;
            $label = 'Last 30 days';
    }

    return [
        'type'         => $type,
        'label'        => $label,
        'from'         => $from->format('Y-m-d 00:00:00'),
        'to_exclusive' => $to->modify('+1 day')->format('Y-m-d 00:00:00'),
        'from_date'    => $from->format('Y-m-d'),
        'to_date'      => $to->format('Y-m-d'),
    ];
}

/** Prints the date-range filter form used by all three report pages. */
function report_filter_form(array $range): void
{
    $opts = ['daily' => 'Daily (today)', 'weekly' => 'Weekly (7 days)', 'monthly' => 'Monthly (30 days)', 'custom' => 'Custom range'];
    echo '<form method="get" class="filter-bar" aria-label="Report date range">';
    echo '<div><label for="range">Period</label><select id="range" name="range" data-range-select>';
    foreach ($opts as $value => $text) {
        echo '<option value="' . e($value) . '"' . ($range['type'] === $value ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    echo '</select></div>';
    echo '<div data-custom-dates><label for="from">From</label><input type="date" id="from" name="from" value="' . e($range['from_date']) . '"></div>';
    echo '<div data-custom-dates><label for="to">To</label><input type="date" id="to" name="to" value="' . e($range['to_date']) . '"></div>';
    echo '<button class="btn" type="submit">Generate report</button></form>';
    echo '<p class="muted small">Showing: <strong>' . e($range['label']) . '</strong> (' . e($range['from_date']) . ' to ' . e($range['to_date']) . ')</p>';
}
