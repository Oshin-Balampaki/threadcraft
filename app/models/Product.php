<?php
declare(strict_types=1);

namespace App\Models;

/** Product - table `products`. Storefront queries and the vendor's own CRUD. */
final class Product extends Model
{
    private const CARD_SELECT = "SELECT p.*, c.name AS category, v.business_name
           FROM products p
           JOIN categories c ON c.category_id = p.category_id
           JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
           WHERE p.status = 'active'";

    /* ---------- storefront ---------- */

    public function recent(int $limit = 4): array
    {
        return $this->rows(self::CARD_SELECT . ' ORDER BY p.created_at DESC, p.product_id DESC LIMIT ' . $limit);
    }

    public function mostViewed(int $limit = 4): array
    {
        return $this->rows(self::CARD_SELECT . ' ORDER BY p.views DESC LIMIT ' . $limit);
    }

    public function mostPurchased(int $limit = 4): array
    {
        return $this->rows(
            "SELECT p.*, c.name AS category, v.business_name, SUM(oi.quantity) AS sold
             FROM order_items oi
             JOIN orders o     ON o.order_id = oi.order_id AND o.status <> 'discarded'
             JOIN products p   ON p.product_id = oi.product_id AND p.status = 'active'
             JOIN categories c ON c.category_id = p.category_id
             JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
             GROUP BY p.product_id, c.name, v.business_name
             ORDER BY sold DESC, p.product_id LIMIT " . $limit
        );
    }

    public function topRated(int $limit = 4): array
    {
        return $this->rows(
            "SELECT p.*, c.name AS category, v.business_name, AVG(r.rating) AS avg_rating, COUNT(r.review_id) AS reviews
             FROM reviews r
             JOIN products p   ON p.product_id = r.product_id AND p.status = 'active'
             JOIN categories c ON c.category_id = p.category_id
             JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
             GROUP BY p.product_id, c.name, v.business_name
             ORDER BY avg_rating DESC, reviews DESC LIMIT " . $limit
        );
    }

    /** Shop search + category + sort. Every value is a bound parameter. */
    public function search(string $q, int $categoryId, string $sort): array
    {
        $where  = ["p.status = 'active'", "v.status = 'active'"];
        $params = [];

        if ($q !== '') {
            $like     = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
            $where[]  = '(p.title LIKE ? OR p.description LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }
        if ($categoryId > 0) {
            $where[]  = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        $orderBy = match ($sort) {
            'price_asc'  => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'popular'    => 'p.views DESC',
            default      => 'p.created_at DESC, p.product_id DESC',
        };

        return $this->rows(
            'SELECT p.*, c.name AS category, v.business_name
             FROM products p
             JOIN categories c ON c.category_id = p.category_id
             JOIN vendors v    ON v.vendor_id = p.vendor_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy,
            $params
        );
    }

    public function findActive(int $id): ?array
    {
        return $this->row(
            "SELECT p.*, c.name AS category, v.business_name,
                    (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE product_id = p.product_id) AS avg_rating
             FROM products p
             JOIN categories c ON c.category_id = p.category_id
             JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
             WHERE p.product_id = ? AND p.status = 'active'",
            [$id]
        );
    }

    public function incrementViews(int $id): void
    {
        $this->query('UPDATE products SET views = views + 1 WHERE product_id = ?', [$id]);
    }

    public function related(int $categoryId, int $excludeId, int $limit = 4): array
    {
        return $this->rows(
            "SELECT p.*, c.name AS category, v.business_name
             FROM products p
             JOIN categories c ON c.category_id = p.category_id
             JOIN vendors v    ON v.vendor_id = p.vendor_id AND v.status = 'active'
             WHERE p.category_id = ? AND p.product_id <> ? AND p.status = 'active'
             ORDER BY p.views DESC LIMIT " . $limit,
            [$categoryId, $excludeId]
        );
    }

    /** Minimal row used when adding to the cart (must be active, vendor active). */
    public function availability(int $id): ?array
    {
        return $this->row(
            "SELECT p.product_id, p.title, p.stock FROM products p
             JOIN vendors v ON v.vendor_id = p.vendor_id AND v.status = 'active'
             WHERE p.product_id = ? AND p.status = 'active'",
            [$id]
        );
    }

    /** Cart lines: prices ALWAYS come from the database, never from the browser. */
    public function forCart(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        return $this->rows(
            "SELECT p.product_id, p.vendor_id, p.title, p.price, p.stock, p.image_url, v.business_name
             FROM products p
             JOIN vendors v ON v.vendor_id = p.vendor_id
             WHERE p.product_id IN ($in) AND p.status = 'active' AND v.status = 'active'",
            $ids
        );
    }

    /* ---------- vendor section ---------- */

    public function listForVendor(int $vendorId): array
    {
        return $this->rows(
            "SELECT p.*, c.name AS category FROM products p
             JOIN categories c ON c.category_id = p.category_id
             WHERE p.vendor_id = ? AND p.status <> 'deleted' ORDER BY p.created_at DESC, p.product_id DESC",
            [$vendorId]
        );
    }

    /** Ownership check: the row is only returned when it belongs to this vendor. */
    public function findOwned(int $id, int $vendorId): ?array
    {
        return $this->row(
            "SELECT * FROM products WHERE product_id = ? AND vendor_id = ? AND status <> 'deleted'",
            [$id, $vendorId]
        );
    }

    public function insert(int $vendorId, array $p, string $image): void
    {
        $this->query(
            'INSERT INTO products (vendor_id, category_id, title, description, price, stock, image_url, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$vendorId, $p['category_id'], $p['title'], $p['description'], $p['price'], $p['stock'], $image, $p['status']]
        );
    }

    public function update(int $id, int $vendorId, array $p, string $image): void
    {
        $this->query(
            'UPDATE products SET category_id = ?, title = ?, description = ?, price = ?, stock = ?, image_url = ?, status = ?
             WHERE product_id = ? AND vendor_id = ?',
            [$p['category_id'], $p['title'], $p['description'], $p['price'], $p['stock'], $image, $p['status'], $id, $vendorId]
        );
    }

    /**
     * Delete a vendor's product. Never ordered: the row is removed.
     * Has order history: soft delete (status = 'deleted') so past orders stay intact.
     * Returns null when not found, otherwise ['title' => ..., 'hard' => bool].
     */
    public function deleteOwned(int $id, int $vendorId): ?array
    {
        $title = $this->scalar('SELECT title FROM products WHERE product_id = ? AND vendor_id = ?', [$id, $vendorId]);
        if ($title === false) {
            return null;
        }
        $ordered = (int) $this->scalar('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id]) > 0;

        if (!$ordered) {
            $this->query('DELETE FROM products WHERE product_id = ? AND vendor_id = ?', [$id, $vendorId]);
        } else {
            $this->query("UPDATE products SET status = 'deleted' WHERE product_id = ? AND vendor_id = ?", [$id, $vendorId]);
        }
        return ['title' => (string) $title, 'hard' => !$ordered];
    }

    public function topViewedForVendor(int $vendorId, int $limit = 5): array
    {
        return $this->rows(
            "SELECT title, views FROM products WHERE vendor_id = ? AND status <> 'deleted' ORDER BY views DESC LIMIT " . $limit,
            [$vendorId]
        );
    }

    /* ---------- admin ---------- */

    public function listAll(): array
    {
        return $this->rows(
            "SELECT p.*, c.name AS category, v.business_name
             FROM products p JOIN categories c ON c.category_id = p.category_id JOIN vendors v ON v.vendor_id = p.vendor_id
             WHERE p.status <> 'deleted' ORDER BY v.business_name, p.title"
        );
    }

    public function setStatus(int $id, string $status): bool
    {
        return $this->query("UPDATE products SET status = ? WHERE product_id = ? AND status <> 'deleted'", [$status, $id])->rowCount() > 0;
    }
}
