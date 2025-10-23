<?php
declare(strict_types=1);

/** CORS básico (ajusta origins en producción) */
function allow_cors(array $origins = ['*'], array $methods = ['GET','POST','PUT','PATCH','DELETE','OPTIONS']): void {
    header('Access-Control-Allow-Origin: ' . implode(',', $origins));
    header('Access-Control-Allow-Methods: ' . implode(',', $methods));
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Allow-Credentials: true');

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function json_response($data, int $status = 200): void {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): void {
    json_response(array_merge(['error' => $message], $extra), $status);
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        json_error('JSON inválido: ' . json_last_error_msg(), 400);
    }
    return is_array($data) ? $data : [];
}