<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/http.php';
require_once __DIR__ . '/../helpers/db/select.php';
require_once __DIR__ . '/../auth/auth.php';

final class AuthController {
    public static function login(): void {
        $body = read_json_body();
        $username = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($username === '' || $password === '') {
            json_error('Username and password are required.', 400);
        }

        $sql = "SELECT id, username, password_hash, name, email, is_active
                  FROM users
                 WHERE username = ?
                 LIMIT 1";
        $rows = select($sql, [$username]);
        if (!$rows) {
            json_error('Invalid credentials.', 401);
        }

        $u = $rows[0];
        if ((int)($u['is_active'] ?? 0) !== 1) {
            json_error('User is inactive.', 403);
        }

        if (!password_verify($password, $u['password_hash'])) {
            json_error('Invalid credentials.', 401);
        }

        // Load roles
        $roleRows = select("SELECT role_id FROM user_roles WHERE user_id = ?", [(int)$u['id']]);
        $roles = array_map(static fn($r) => (int)$r['role_id'], $roleRows);

        $token = gerarToken($u['username']);

        json_response([
            'user'  => [
                'username' => $u['username'],
                'name'     => $u['name'],
                'email'    => $u['email'],
                'roles'    => $roles,
            ],
            'token' => $token,
        ]);
    }
}
