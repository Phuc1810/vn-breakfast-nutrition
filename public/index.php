<?php
declare(strict_types=1);

/**
 * Front Controller duy nhất (PROJECT_SPEC §10).
 * Chỉ thư mục public/ được mở ra Internet.
 */

// Cho phép PHP Built-in Server (local dev: php -S ... -t public public/index.php) phục vụ trực tiếp file tĩnh (CSS/JS/ảnh)
if (PHP_SAPI === 'cli-server') {
    $reqPath = rawurldecode((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
    $staticFile = realpath(__DIR__ . $reqPath);
    $publicRoot = realpath(__DIR__);
    if ($reqPath !== '/' && $staticFile !== false && $publicRoot !== false
        && str_starts_with($staticFile, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($staticFile)
        && strtolower(pathinfo($staticFile, PATHINFO_EXTENSION)) !== 'php'
    ) {
        return false;
    }
}

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config/database.php';

use App\Core\Env;
use App\Core\Router;
use App\Core\Session;

Env::load(dirname(__DIR__) . '/.env');
date_default_timezone_set((string)config('timezone', 'Asia/Ho_Chi_Minh'));

// Header bảo mật cơ bản
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

Session::start();

$router = new Router();
require dirname(__DIR__) . '/routes/web.php';
require dirname(__DIR__) . '/routes/api.php';

try {
    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
} catch (Throwable $e) {
    $logLine = sprintf(
        "[%s] %s in %s:%d\n",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    );
    @file_put_contents(dirname(__DIR__) . '/storage/logs/app.log', $logLine, FILE_APPEND);

    http_response_code(500);
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $isDebug = (bool)config('debug', false);

    if (str_starts_with($path, '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'data'    => null,
            'message' => $isDebug ? $e->getMessage() : 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.',
            'errors'  => ['code' => 'INTERNAL_ERROR'],
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo $isDebug
            ? '<h1>500 Internal Server Error</h1><pre>' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>'
            : '<h1>500 — Đã xảy ra lỗi hệ thống</h1><p>Vui lòng thử lại sau ít phút.</p>';
    }
}
