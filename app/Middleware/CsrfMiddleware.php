<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;

/**
 * Bảo vệ CSRF cho mọi thao tác ghi POST/PUT/PATCH/DELETE (trả 419 nếu hết hạn).
 */
final class CsrfMiddleware
{
    public function handle(): bool
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return true;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf_token'] ?? null);
        if (Session::verifyCsrf(is_string($token) ? $token : null)) {
            return true;
        }

        http_response_code(419);
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (str_starts_with($path, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'data'    => null,
                'message' => 'Phiên làm việc (CSRF token) đã hết hạn. Vui lòng thử lại.',
                'errors'  => ['code' => 'CSRF_EXPIRED'],
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo '419 — Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
        }
        return false;
    }
}
