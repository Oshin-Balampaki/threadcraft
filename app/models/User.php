<?php
declare(strict_types=1);

namespace App\Models;

/** User - table `users` (customers, vendor owners and admins share it; `role` tells them apart). */
final class User extends Model
{
    public function findByEmailRole(string $email, string $role): ?array
    {
        return $this->row('SELECT * FROM users WHERE email = ? AND role = ?', [$email, $role]);
    }

    public function touchLogin(int $userId): void
    {
        $this->query('UPDATE users SET last_login = NOW() WHERE user_id = ?', [$userId]);
    }

    /** INSERT a user (password stored as a bcrypt hash). Returns the new id. */
    public function create(string $email, string $password, string $fullName, string $phone, string $role): int
    {
        $this->query(
            'INSERT INTO users (email, password_hash, full_name, phone, role) VALUES (?, ?, ?, ?, ?)',
            [$email, password_hash($password, PASSWORD_DEFAULT), $fullName, $phone, $role]
        );
        return (int) $this->pdo()->lastInsertId();
    }

    public function profile(int $userId): ?array
    {
        return $this->row('SELECT full_name, email, phone FROM users WHERE user_id = ?', [$userId]);
    }

    public function updateProfile(int $userId, string $name, string $phone): void
    {
        $this->query('UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?', [$name, $phone, $userId]);
    }

    public function passwordMatches(int $userId, string $password): bool
    {
        return password_verify($password, (string) $this->scalar('SELECT password_hash FROM users WHERE user_id = ?', [$userId]));
    }

    public function updatePassword(int $userId, string $newPassword): void
    {
        $this->query('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    }
}
