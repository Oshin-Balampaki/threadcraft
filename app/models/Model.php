<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOStatement;

/** Model - base class: gives every model prepared-statement helpers over the shared PDO. */
abstract class Model
{
    protected function pdo(): PDO
    {
        return Database::pdo();
    }

    protected function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    protected function rows(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    protected function row(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    protected function scalar(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    /** True when the exception is MySQL error 1062 (duplicate key). */
    public static function isDuplicate(\PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? 0) === 1062;
    }
}
