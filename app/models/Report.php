<?php
declare(strict_types=1);

namespace App\Models;

/** Report - aggregate SELECT queries for the three dashboards and report pages. */
final class Report extends Model
{
    private const SALE = OrderStatus::SALE_SQL;

    /* ---------- customer ---------- */

    public function customerDashboard(int $userId): array
    {
        $stats = $this->row(
            "SELECT COUNT(*) AS orders,
                    SUM(status IN ('pending','accepted','ready','shipped')) AS active,
                    COALESCE(SUM(CASE WHEN status <> 'discarded' THEN total_amount END), 0) AS spent
             FROM orders WHERE user_id = ?",
            [$userId]
        );
        $items = (int) $this->scalar(
            "SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi
             JOIN orders o ON o.order_id = oi.order_id
             WHERE o.user_id = ? AND o.status <> 'discarded'",
            [$userId]
        );
        return [$stats, $items];
    }

    public function customerTotals(int $userId, array $win): array
    {
        return $this->row(
            "SELECT COUNT(DISTINCT o.order_id) AS orders,
                    COALESCE(SUM(oi.quantity), 0) AS products,
                    COALESCE(SUM(oi.subtotal), 0) AS spent
             FROM orders o JOIN order_items oi ON oi.order_id = o.order_id
             WHERE o.user_id = ? AND o.status <> 'discarded'
               AND o.created_at >= ? AND o.created_at < ?",
            [$userId, ...$win]
        );
    }

    public function customerTransactions(int $userId, array $win): array
    {
        return $this->rows(
            'SELECT o.*, v.business_name,
                    (SELECT SUM(quantity) FROM order_items WHERE order_id = o.order_id) AS items
             FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
             WHERE o.user_id = ? AND o.created_at >= ? AND o.created_at < ?
             ORDER BY o.created_at DESC',
            [$userId, ...$win]
        );
    }

    /* ---------- vendor ---------- */

    public function vendorDashboard(int $vendorId): array
    {
        $prod = $this->row(
            "SELECT COUNT(*) AS products, COALESCE(SUM(stock), 0) AS stock
             FROM products WHERE vendor_id = ? AND status <> 'deleted'",
            [$vendorId]
        );
        $ord = $this->row(
            "SELECT SUM(status = 'pending') AS pending,
                    COALESCE(SUM(CASE WHEN status IN " . self::SALE . " THEN total_amount END), 0) AS revenue
             FROM orders WHERE vendor_id = ?",
            [$vendorId]
        );
        $units = (int) $this->scalar(
            "SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi
             JOIN orders o ON o.order_id = oi.order_id
             WHERE o.vendor_id = ? AND o.status IN " . self::SALE,
            [$vendorId]
        );
        $recent = $this->rows(
            'SELECT o.*, u.full_name FROM orders o JOIN users u ON u.user_id = o.user_id
             WHERE o.vendor_id = ? ORDER BY o.created_at DESC LIMIT 5',
            [$vendorId]
        );
        return [$prod, $ord, $units, $recent];
    }

    public function vendorProductsAdded(int $vendorId, array $win): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM products WHERE vendor_id = ? AND status <> 'deleted' AND created_at >= ? AND created_at < ?",
            [$vendorId, ...$win]
        );
    }

    public function vendorSold(int $vendorId, array $win): array
    {
        return $this->row(
            "SELECT COALESCE(SUM(oi.quantity), 0) AS units, COALESCE(SUM(oi.subtotal), 0) AS revenue
             FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
             WHERE o.vendor_id = ? AND o.status IN " . self::SALE . " AND o.created_at >= ? AND o.created_at < ?",
            [$vendorId, ...$win]
        );
    }

    public function vendorSoldItems(int $vendorId, array $win): array
    {
        return $this->rows(
            "SELECT p.title, SUM(oi.quantity) AS units, SUM(oi.subtotal) AS revenue
             FROM order_items oi
             JOIN orders o   ON o.order_id = oi.order_id
             JOIN products p ON p.product_id = oi.product_id
             WHERE o.vendor_id = ? AND o.status IN " . self::SALE . " AND o.created_at >= ? AND o.created_at < ?
             GROUP BY p.product_id, p.title ORDER BY units DESC",
            [$vendorId, ...$win]
        );
    }

    public function vendorTransactions(int $vendorId, array $win): array
    {
        return $this->rows(
            'SELECT o.*, u.full_name FROM orders o JOIN users u ON u.user_id = o.user_id
             WHERE o.vendor_id = ? AND o.created_at >= ? AND o.created_at < ? ORDER BY o.created_at DESC',
            [$vendorId, ...$win]
        );
    }

    /* ---------- admin ---------- */

    public function adminDashboard(): array
    {
        $counts = $this->row(
            "SELECT (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customers,
                    (SELECT COUNT(*) FROM vendors)                         AS vendors,
                    (SELECT COUNT(*) FROM products WHERE status = 'active') AS products,
                    (SELECT COUNT(*) FROM orders)                          AS orders,
                    (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status IN " . self::SALE . ") AS revenue"
        );
        $topVendors = $this->rows(
            "SELECT v.business_name, COUNT(o.order_id) AS orders, COALESCE(SUM(o.total_amount), 0) AS revenue
             FROM vendors v LEFT JOIN orders o ON o.vendor_id = v.vendor_id AND o.status IN " . self::SALE . "
             GROUP BY v.vendor_id, v.business_name ORDER BY revenue DESC"
        );
        $recent = $this->rows(
            'SELECT o.*, u.full_name, v.business_name FROM orders o
             JOIN users u ON u.user_id = o.user_id JOIN vendors v ON v.vendor_id = o.vendor_id
             ORDER BY o.created_at DESC LIMIT 6'
        );
        return [$counts, $topVendors, $recent];
    }

    public function adminTotals(array $win): array
    {
        return $this->row(
            "SELECT COUNT(DISTINCT o.order_id) AS orders, COALESCE(SUM(oi.quantity), 0) AS units, COALESCE(SUM(oi.subtotal), 0) AS revenue
             FROM orders o JOIN order_items oi ON oi.order_id = o.order_id
             WHERE o.status IN " . self::SALE . " AND o.created_at >= ? AND o.created_at < ?",
            $win
        );
    }

    public function adminByVendor(array $win): array
    {
        return $this->rows(
            "SELECT v.business_name, COUNT(DISTINCT o.order_id) AS orders, SUM(oi.quantity) AS units, SUM(oi.subtotal) AS revenue
             FROM orders o
             JOIN vendors v      ON v.vendor_id = o.vendor_id
             JOIN order_items oi ON oi.order_id = o.order_id
             WHERE o.status IN " . self::SALE . " AND o.created_at >= ? AND o.created_at < ?
             GROUP BY v.vendor_id, v.business_name ORDER BY revenue DESC",
            $win
        );
    }

    public function adminByCategory(array $win): array
    {
        return $this->rows(
            "SELECT c.name, SUM(oi.quantity) AS units, SUM(oi.subtotal) AS revenue
             FROM orders o
             JOIN order_items oi ON oi.order_id = o.order_id
             JOIN products p     ON p.product_id = oi.product_id
             JOIN categories c   ON c.category_id = p.category_id
             WHERE o.status IN " . self::SALE . " AND o.created_at >= ? AND o.created_at < ?
             GROUP BY c.category_id, c.name ORDER BY revenue DESC",
            $win
        );
    }
}
