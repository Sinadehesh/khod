<?php
declare(strict_types=1);

// Front controller. Local development: php -S localhost:8000 index.php
if (PHP_SAPI === 'cli-server') {
    $p = urldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (preg_match('#^/(app|data)(/|$)|^/config(\.sample)?\.php$|/\.#', $p)) {
        http_response_code(403);
        exit;
    }
    if ($p !== '/' && is_file(__DIR__ . $p) && preg_match('#^/(assets|uploads)/[^\0]+\.(css|js|svg|woff2|png|jpe?g|webp|gif|ico|txt)$#i', $p)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$path = '/' . trim(rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if (str_starts_with($path, '/admin')) {
        require ROOT . '/app/admin.php';
        exit;
    }
    if (str_starts_with($path, '/api/')) {
        require ROOT . '/app/api.php';
        exit;
    }
    require ROOT . '/app/routes.php';
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    if (str_starts_with($path, '/api/') || str_starts_with($path, '/admin/api/')) json_error('خطای داخلی سرور. دوباره تلاش کنید.', 500);
    echo cfg('debug') ? '<pre>' . e((string) $e) . '</pre>' : 'خطای داخلی سرور. لطفاً کمی بعد دوباره تلاش کنید.';
}
