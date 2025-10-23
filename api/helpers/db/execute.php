<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

/**
 * Para INSERT/UPDATE/DELETE/DDL (NO SELECT).
 * Retorna ['rowCount'=>int, 'lastInsertId'=>string|null]
 */
function execute(string $sql, array $params = []): array {
    $head = strtoupper(strtok(ltrim($sql), " \t\n\r"));
    if ($head === 'SELECT') {
        throw new InvalidArgumentException('Usa select() para SELECT.');
    }
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $res = ['rowCount' => $stmt->rowCount(), 'lastInsertId' => null];
        if ($head === 'INSERT') {
            $id = $pdo->lastInsertId();
            if ($id !== '0') $res['lastInsertId'] = $id;
        }
        return $res;
    } catch (PDOException $e) {
        throw new RuntimeException('Error EXECUTE: ' . $e->getMessage(), 500);
    }
}

/** Ejecuta un closure dentro de transacción */
function runInTransaction(callable $fn) {
    $pdo = getDbConnection();
    try {
        $pdo->beginTransaction();
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw new RuntimeException('Transacción falló: ' . $e->getMessage(), 500);
    }
}
