<?php
declare(strict_types=1);

namespace App\Models;

/** Review - table `reviews` (one review per customer per product). */
final class Review extends Model
{
    public function forProduct(int $productId): array
    {
        return $this->rows(
            'SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.user_id = r.user_id
             WHERE r.product_id = ? ORDER BY r.created_at DESC',
            [$productId]
        );
    }

    /** @throws \PDOException 1062 when the customer already reviewed this product */
    public function add(int $productId, int $userId, int $rating, string $comment): void
    {
        $this->query(
            'INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)',
            [$productId, $userId, $rating, $comment]
        );
    }

    public function deleteOwn(int $reviewId, int $userId): void
    {
        $this->query('DELETE FROM reviews WHERE review_id = ? AND user_id = ?', [$reviewId, $userId]);
    }
}
