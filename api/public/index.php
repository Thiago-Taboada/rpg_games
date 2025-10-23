<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/http.php';

allow_cors(['*']);

set_exception_handler(function(Throwable $e){
    $code = $e->getCode();
    if ($code < 400 || $code >= 600) $code = 500;
    json_error($e->getMessage(), $code);
});

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// 1) PATH_INFO cuando usas /index.php/v1/health
$path = $_SERVER['PATH_INFO'] ?? '';

// 2) Fallback: derivar desde REQUEST_URI (URLs “bonitas” con .htaccess)
if ($path === '' || $path === null) {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $uriPath = parse_url($uri, PHP_URL_PATH) ?? '/';

    // Base donde vive index.php (p.ej. /RPG_GAMES/api/public)
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = rtrim(str_replace('\\','/', dirname($scriptName)), '/');

    if ($base !== '' && str_starts_with($uriPath, $base)) {
        $path = substr($uriPath, strlen($base));
    } else {
        $path = $uriPath;
    }
    if ($path === '') $path = '/';
}

if (!str_starts_with($path, '/v1')) {
    json_error('Route not found (use /v1/...)', 404);
}

$pathV1 = substr($path, 3) ?: '/';

if ($pathV1 !== '/') {
    $pathV1 = rtrim($pathV1, '/');
}

require_once __DIR__ . '/../routes/v1.php';

[$handler, $params, $protected] = match_route($method, $pathV1) ?? [null, null, null];
if (!$handler) json_error('Route not found', 404);

if ($protected) {
    require_once __DIR__ . '/../auth/middleware.php';
    middleware_auth();
}

call_user_func_array($handler, $params);
