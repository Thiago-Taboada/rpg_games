<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/env.php';   // << añadido
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../helpers/http.php';
require_once __DIR__ . '/../helpers/db/select.php';

/** Try to get the raw Authorization header from multiple sources */
function get_authorization_header(): ?string {
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) return $_SERVER['HTTP_AUTHORIZATION'];
    if (!empty($_SERVER['Authorization']))       return $_SERVER['Authorization'];

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0 && !empty($v)) return $v;
            }
        }
    }
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0 && !empty($v)) return $v;
            }
        }
    }
    return null;
}

/** Extract Bearer token from the Authorization header */
function get_bearer_token(?string $authHeader): ?string {
    if (!$authHeader) return null;
    if (preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $m)) {
        return trim($m[1]);
    }
    return null;
}

/** Middleware: validates token and loads user + roles into request context */
function middleware_auth(): void {
    $authHeader = get_authorization_header();
    $token = get_bearer_token($authHeader);

    if (!$token) {
        json_error('Missing Authorization Bearer', 401);
    }

    $username = validarToken($token);
    if ($username === false) {
        json_error('Token invalid or expired', 401);
    }

    // Load user row
    $userRows = select(
        "SELECT id, username, name, email, is_active
           FROM users
          WHERE username = ?
          LIMIT 1",
        [$username]
    );
    if (!$userRows) {
        json_error('User not found for this token', 401);
    }
    $user = $userRows[0];

    if ((int)($user['is_active'] ?? 0) !== 1) {
        json_error('User is inactive', 403);
    }

    // Load roles
    $roleRows = select("SELECT role_id FROM user_roles WHERE user_id = ?", [(int)$user['id']]);
    $roles = array_map(static fn($r) => (int)$r['role_id'], $roleRows);

    // Expose in request context
    $_REQUEST['_auth'] = [
        'id'       => (int)$user['id'],
        'username' => $user['username'],
        'name'     => $user['name'],
        'email'    => $user['email'],
        'roles'    => $roles,   // e.g. [1] ADMIN, [2] PLAYER
    ];
}
