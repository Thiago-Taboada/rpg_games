<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/http.php';
require_once __DIR__ . '/../controllers/HealthController.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/UsersController.php';
require_once __DIR__ . '/../auth/middleware.php';

/**
 * Devuelve [callable, params, protected] o null si no matchea.
 */
function match_route(string $method, string $path) {
    $routes = [
        // Públicas
        ['GET',  '#^/health$#',            [HealthController::class, 'index'], false],
        ['POST', '#^/auth/login$#',        [AuthController::class,   'login'], false],

        // Protegidas
        ['GET',    '#^/users/me$#',          [UsersController::class, 'me'],     true],
        ['GET',    '#^/users$#',             [UsersController::class, 'index'],  true],
        ['POST',   '#^/users$#',             [UsersController::class, 'create'], true],
        ['GET',    '#^/users/([^/]+)$#',     [UsersController::class, 'show'],   true],
        ['PUT',    '#^/users/([^/]+)$#',     [UsersController::class, 'update'], true],
        ['DELETE', '#^/users/([^/]+)$#',     [UsersController::class, 'delete'], true],
    ];

    foreach ($routes as [$m, $regex, $handler, $protected]) {
        if ($m === $method && preg_match($regex, $path, $mats)) {
            array_shift($mats);
            return [$handler, $mats, $protected];
        }
    }
    return null;
}
