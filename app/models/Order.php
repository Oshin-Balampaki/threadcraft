<?php
declare(strict_types=1);

namespace App\Models;

use PDOException;
use RuntimeException;

/** Order - tables `orders` and `order_items`. */
final class Order extends Model
{
    /**
     * Checkout: INSERT orders + order_items and UPDATE stock inside ONE transaction.
     * One order is created per vendor. Returns the new order ids.
     * @throws RuntimeException when an item sold out (message is safe to show)
     * @throws PDOException on any other database error
     */
    public function place(int $userId, array $lines, string $method, string $address): array
    {
        $pdo = $this->pdo();
        try {
            $pdo->beginTransaction();

            $insOrder = $pdo->prepare(
                'INSERT INTO orders (user_id, vendor_id, total_amount, delivery_method, delivery_address, payment_method)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)'
            );
            // Only decrements when enough stock remains - prevents overselling.
            $decStock = $pdo->prepare(
                "UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ? AND status = 'active'"
            );

            $byVendor = [];
            foreach ($lines as $l) {
                $byVendor[$l['vendor_id']][] = $l;
            }

            $orderIds = [];
            foreach ($byVendor as $vendorId => $vLines) {
                $vTotal = round(array_sum(array_column($vLines, 'line_total')), 2);
                $insOrder->execute([$userId, $vendorId, $vTotal, $method, $method === 'delivery' ? $address : null, 'cod']);
                $orderId = (int) $pdo->lastInsertId();
                $orderIds[] = $orderId;

                foreach ($vLines as $l) {
                    $decStock->execute([$l['qty'], $l['product_id'], $l['qty']]);
                    if ($decStock->rowCount() !== 1) {
                        throw new RuntimeException('"' . $l['title'] . '" just sold out or has less stock than your cart.');
                    }
                    $insItem->execute([$orderId, $l['product_id'], $l['qty'], $l['price'], $l['line_total']]);
                }
            }

            $pdo->commit();
            return $orderIds;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /* ---------- customer ---------- */

    public function byIdsForCustomer(array $ids, int $userId): array
    {
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        return $this->rows(
            "SELECT o.*, v.business_name FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
             WHERE o.order_id IN ($in) AND o.user_id = ? ORDER BY o.order_id",
            [...$ids, $userId]
        );
    }

    /** Filters on user_id too, so customers can only open their own orders (prevents IDOR). */
    public function findForCustomer(int $orderId, int $userId): ?array
    {
        return $this->row(
            'SELECT o.*, v.business_name, v.address AS vendor_address
             FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
             WHERE o.order_id = ? AND o.user_id = ?',
            [$orderId, $userId]
        );
    }

    public function items(int $orderId): array
    {
        return $this->rows(
            'SELECT oi.*, p.title, p.image_url FROM order_items oi
             JOIN products p ON p.product_id = oi.product_id WHERE oi.order_id = ?',
            [$orderId]
        );
    }

    public function listForCustomer(int $userId): array
    {
        return $this->rows(
            'SELECT o.*, v.business_name,
                    (SELECT SUM(quantity) FROM order_items WHERE order_id = o.order_id) AS items
             FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
             WHERE o.user_id = ? ORDER BY o.created_at DESC',
            [$userId]
        );
    }

    public function recentForCustomer(int $userId, int $limit = 5): array
    {
        return $this->rows(
            'SELECT o.*, v.business_name FROM orders o JOIN vendors v ON v.vendor_id = o.vendor_id
             WHERE o.user_id = ? ORDER BY o.created_at DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    /* ---------- vendor ---------- */

    /** Lock the row; filtering by vendor_id stops a vendor touching someone else's order. */
    public function changeStatus(int $orderId, int $vendorId, string $newStatus): ?string
    {
        $pdo = $this->pdo();
        try {
            $pdo->beginTransaction();
            $order = $this->row(
                'SELECT status, delivery_method FROM orders WHERE order_id = ? AND vendor_id = ? FOR UPDATE',
                [$orderId, $vendorId]
            );

            if (!$order || !array_key_exists($newStatus, OrderStatus::transitions($order['status'], $order['delivery_method']))) {
                $pdo->rollBack();
                return null;
            }

            $this->query('UPDATE orders SET status = ? WHERE order_id = ? AND vendor_id = ?', [$newStatus, $orderId, $vendorId]);

            if ($newStatus === 'discarded') {
                // Put the reserved stock back on the shelf.
                $this->query(
                    'UPDATE products p JOIN order_items oi ON oi.product_id = p.product_id
                     SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?',
                    [$orderId]
                );
            }
            $pdo->commit();
            return OrderStatus::label($newStatus, $order['delivery_method']);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function listForVendor(int $vendorId, string $statusFilter): array
    {
        $sql = 'SELECT o.*, u.full_name, u.phone FROM orders o JOIN users u ON u.user_id = o.user_id WHERE o.vendor_id = ?';
        $params = [$vendorId];
        if ($statusFilter !== '') {
            $sql .= ' AND o.status = ?';
            $params[] = $statusFilter;
        }
        return $this->rows($sql . ' ORDER BY o.created_at DESC', $params);
    }

    /** Line items for many orders at once: [order_id => [rows]]. */
    public function itemsForOrders(array $orders): array
    {
        $items = [];
        if (!$orders) {
            return $items;
        }
        $ids = array_column($orders, 'order_id');
        $in  = implode(',', array_fill(0, count($ids), '?'));
        foreach ($this->rows(
            "SELECT oi.*, p.title FROM order_items oi JOIN products p ON p.product_id = oi.product_id WHERE oi.order_id IN ($in)",
            $ids
        ) as $row) {
            $items[$row['order_id']][] = $row;
        }
        return $items;
    }

    /* ---------- admin ---------- */

    public function listAll(string $statusFilter): array
    {
        $sql = 'SELECT o.*, u.full_name, v.business_name,
                       (SELECT SUM(quantity) FROM order_items WHERE order_id = o.order_id) AS items
                FROM orders o
                JOIN users u   ON u.user_id = o.user_id
                JOIN vendors v ON v.vendor_id = o.vendor_id';
        $params = [];
        if ($statusFilter !== '') {
            $sql .= ' WHERE o.status = ?';
            $params[] = $statusFilter;
        }
        return $this->rows($sql . ' ORDER BY o.created_at DESC', $params);
    }
}
