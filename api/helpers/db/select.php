<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

/**
 * Ejecuta un SELECT seguro (placeholders ? o :named).
 * Lanza InvalidArgumentException si no empieza con SELECT.
 */
function select(string $sql, array $params = []): array {
    $trim = ltrim($sql);
    if (stripos($trim, 'SELECT') !== 0) {
        throw new InvalidArgumentException('Solo se permite SELECT en select().');
    }
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        throw new RuntimeException('Error SELECT: ' . $e->getMessage(), 500);
    }
}
