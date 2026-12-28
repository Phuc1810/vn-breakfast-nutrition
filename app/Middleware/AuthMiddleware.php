<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use Database;

/**
 * Xác thực phiên người dùng trên MỖI request:
 * - Kiểm tra users.status = 'active'
 * - Kiểm tra users.session_version khớp phiên hiện tại (thu hồi phiên toàn cục)
 * - Chặn API ghi DB khi users.birth_date IS NULL (thoát giữa chừng sau Google OAuth)
 * Lưu ý Deferred Sign-up: KHÔNG gắn middleware này lên GET /custom-meal hay GET /meal-plan.
 */
final class AuthMiddleware
{
    public function handle(): bool
    {
        Session::start();
        $userId = Session::get('user_id');
        $sessionVer = Session::get('session_version');

        if (!$userId) {
            return $this->deny(401, 'UNAUTHENTICATED', 'Vui lòng đăng nhập miễn phí để tiếp tục.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, role, status, session_version, birth_date FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int)$userId]);
        $user = $stmt->fetch();

        if ($user === false || (int)$user['session_version'] !== (int)$sessionVer) {
            Session::destroy();
            return $this->deny(401, 'SESSION_REVOKED', 'Phiên đăng nhập đã hết hiệu lực. Vui lòng đăng nhập lại.');
        }

        if ($user['status'] !== 'active') {
            Session::destroy();
            return $this->deny(403, 'ACCOUNT_LOCKED', 'Tài khoản đã bị khóa.');
        }

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $isWrite = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        if ($isWrite && empty($user['birth_date'])) {
            return $this->deny(403, 'PROFILE_INCOMPLETE', 'Vui lòng hoàn tất ngày sinh trước khi lưu dữ liệu.');
        }

        return true;
    }

    private function deny(int $status, string $code, string $message): bool
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (str_starts_with($path, '/api/')) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'data'    => null,
                'message' => $message,
                'errors'  => ['code' => $code],
            ], JSON_UNESCAPED_UNICODE);
            return false;
        }

        http_response_code(302);
        header('Location: ' . url('/auth'));
        return false;
    }
}
