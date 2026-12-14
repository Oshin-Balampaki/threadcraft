<?php
declare(strict_types=1);

namespace App\Models;

use PDOException;

/** Vendor - table `vendors` (business details; each vendor is linked to one `users` row). */
final class Vendor extends Model
{
    public const TYPES = ['Tailor', 'Boutique', 'Artisan Cooperative', 'Footwear Maker', 'Accessories Maker'];

    /** INSERT into users AND vendors inside one transaction. @throws PDOException */
    public function register(array $owner, string $password, array $business): void
    {
        $pdo = $this->pdo();
        try {
            $pdo->beginTransaction();
            $userId = (new User())->create($owner['email'], $password, $owner['full_name'], $owner['phone'], 'vendor');
            $this->query(
                'INSERT INTO vendors (user_id, business_name, business_type, address) VALUES (?, ?, ?, ?)',
                [$userId, $business['business_name'], $business['business_type'], $business['address']]
            );
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findByUser(int $userId): ?array
    {
        return $this->row('SELECT vendor_id, business_name, status FROM vendors WHERE user_id = ?', [$userId]);
    }

    public function details(int $vendorId): ?array
    {
        return $this->row(
            'SELECT v.*, u.full_name, u.email, u.phone FROM vendors v JOIN users u ON u.user_id = v.user_id WHERE v.vendor_id = ?',
            [$vendorId]
        );
    }

    /** UPDATE vendors + users in one transaction. */
    public function updateDetails(int $vendorId, array $owner, array $business): void
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        $this->query(
            'UPDATE vendors SET business_name = ?, business_type = ?, address = ? WHERE vendor_id = ?',
            [$business['business_name'], $business['business_type'], $business['address'], $vendorId]
        );
        $this->query(
            'UPDATE users u JOIN vendors v ON v.user_id = u.user_id SET u.full_name = ?, u.phone = ? WHERE v.vendor_id = ?',
            [$owner['full_name'], $owner['phone'], $vendorId]
        );
        $pdo->commit();
    }
}
