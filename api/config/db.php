<?php
declare(strict_types=1);

/**
 * PDO singleton (MariaDB/MySQL).
 * No defaults: requires /config/env.php with DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
 */
function getDbConnection(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $envPath = __DIR__ . '/env.php';
    if (!file_exists($envPath)) {
        throw new RuntimeException('Missing /config/env.php with DB_* constants', 500);
    }
    require_once $envPath;

    foreach (['DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASS'] as $const) {
        if (!defined($const) || constant($const) === '') {
            throw new RuntimeException("Missing required constant {$const} in /config/env.php", 500);
        }
    }

    $host = DB_HOST;
    $port = DB_PORT;
    $name = DB_NAME;
    $user = DB_USER;
    $pass = DB_PASS;
    $charset = 'utf8mb4';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ]);
        return $pdo;
    } catch (PDOException $e) {
        throw new RuntimeException('DB connection error: ' . $e->getMessage(), 500);
    }
}
