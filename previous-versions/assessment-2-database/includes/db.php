<?php
/**
 * db.php - PDO connection to the ThreadCraft MySQL database.
 *
 * Defaults match a fresh XAMPP install (user "root", empty password).
 * Change the values below, or set the TC_DB_* environment variables.
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;               // one shared connection per request

    if ($pdo === null) {
        $host = getenv('TC_DB_HOST') ?: '127.0.0.1';
        $port = getenv('TC_DB_PORT') ?: '3306';
        $name = getenv('TC_DB_NAME') ?: 'threadcraft';
        $user = getenv('TC_DB_USER') ?: 'root';
        $pass = getenv('TC_DB_PASS') ?: '';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // throw on SQL errors
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:45'", // Nepal time
            ]);
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('Database connection failed. Is MySQL running and has threadcraft.sql been imported?');
        }
    }

    return $pdo;
}
