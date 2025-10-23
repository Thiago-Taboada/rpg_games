<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/http.php';
require_once __DIR__ . '/../helpers/db/select.php';
require_once __DIR__ . '/../helpers/db/execute.php';

final class UsersController {

    /** Helpers de autorización */
    private static function auth(): array {
        return $_REQUEST['_auth'] ?? [];
    }
    private static function authUsername(): ?string {
        return self::auth()['username'] ?? null;
    }
    private static function authRoles(): array {
        return self::auth()['roles'] ?? [];
    }
    private static function isAdmin(): bool {
        return in_array(1, self::authRoles(), true); // role_id 1 = ADMIN
    }

    /** Returns the authenticated user (by token) */
    public static function me(): void {
        $username = self::authUsername();
        if (!$username) json_error('Missing user context.', 500);

        $rows = select(
            "SELECT username, name, email, is_active
               FROM users
              WHERE username = ?",
            [$username]
        );
        if (!$rows) json_error('User not found.', 404);

        // Opcional: añadir roles en la respuesta
        $data = $rows[0];
        $data['roles'] = self::authRoles();

        json_response($data);
    }

    /** List users (ADMIN only) */
    public static function index(): void {
        if (!self::isAdmin()) {
            json_error('Forbidden: admin only.', 403);
        }
        $rows = select("SELECT username, name, email, is_active FROM users LIMIT 100", []);
        json_response($rows);
    }

    /** Show one user by username (ADMIN or PLAYER) */
    public static function show(string $username): void {
        $rows = select(
            "SELECT username, name, email, is_active
            FROM users
            WHERE username = ?",
            [$username]
        );
        if (!$rows) json_error('User not found.', 404);

        $data = $rows[0];

        // If not admin, remove email field
        $roles = $_REQUEST['_auth']['roles'] ?? [];
        $isAdmin = in_array(1, $roles, true); // role_id 1 = ADMIN
        if (!$isAdmin) {
            unset($data['email']);
        }

        json_response($data);
    }

    /** Create user (ADMIN only) */
    public static function create(): void {
        if (!self::isAdmin()) {
            json_error('Forbidden: admin only.', 403);
        }

        $b = read_json_body();

        $username = trim((string)($b['username'] ?? ''));
        $name     = trim((string)($b['name'] ?? ''));
        $email    = trim((string)($b['email'] ?? ''));
        $password = (string)($b['password'] ?? '');
        $isActive = array_key_exists('is_active', $b) ? (int)$b['is_active'] : 1;

        if ($username === '' || $name === '' || $email === '' || $password === '') {
            json_error('username, name, email and password are required.', 422);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $res = execute(
                "INSERT INTO users (username, name, email, password_hash, is_active)
                 VALUES (?, ?, ?, ?, ?)",
                [$username, $name, $email, $hash, $isActive]
            );
        } catch (RuntimeException $e) {
            json_error('Could not create user: ' . $e->getMessage(), 400);
        }

        json_response(['ok' => true, 'username' => $username], 201);
    }

    /** Update user (ADMIN can update anyone; PLAYER can only update himself) */
    public static function update(string $username): void {
        $authUser = self::authUsername();
        $isAdmin  = self::isAdmin();

        if (!$isAdmin && $authUser !== $username) {
            json_error('Forbidden: you can only update your own profile.', 403);
        }

        $b = read_json_body();

        $fields = [];
        $params = [];

        if (array_key_exists('name', $b)) {
            $fields[] = 'name = ?';
            $params[] = trim((string)$b['name']);
        }
        if (array_key_exists('email', $b)) {
            $fields[] = 'email = ?';
            $params[] = trim((string)$b['email']);
        }
        if (array_key_exists('is_active', $b)) {
            // Solo admin puede cambiar is_active
            if (!$isAdmin) {
                json_error('Forbidden: only admin can change is_active.', 403);
            }
            $fields[] = 'is_active = ?';
            $params[] = (int)$b['is_active'];
        }
        if (array_key_exists('password', $b) && $b['password'] !== '') {
            $fields[] = 'password_hash = ?';
            $params[] = password_hash((string)$b['password'], PASSWORD_DEFAULT);
        }

        if (!$fields) {
            json_error('Nothing to update.', 422);
        }

        $params[] = $username;

        $res = execute(
            'UPDATE users SET ' . implode(', ', $fields) . ' WHERE username = ?',
            $params
        );

        json_response(['ok' => true, 'affected' => $res['rowCount']]);
    }

    /** Delete user (ADMIN only) */
    public static function delete(string $username): void {
        if (!self::isAdmin()) {
            json_error('Forbidden: admin only.', 403);
        }
        $res = execute('DELETE FROM users WHERE username = ?', [$username]);
        json_response(['ok' => true, 'affected' => $res['rowCount']]);
    }
}
