<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/http.php';
require_once __DIR__ . '/../helpers/db/select.php';

final class HealthController {
    public static function index(): void {
        try {
            $r = select('SELECT 1 AS ok');
            $ok = isset($r[0]['ok']) && (int)$r[0]['ok'] === 1;
            json_response(['status' => 'ok', 'db' => $ok ? 'ok' : 'fail']);
        } catch (Throwable $e) {
            json_error('DB NO OK: ' . $e->getMessage(), 500);
        }
    }
}
