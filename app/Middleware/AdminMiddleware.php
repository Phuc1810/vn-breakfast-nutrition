<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Session;
use Database;

/**
 * Bảo vệ toàn bộ /admin/* và /api/admin/*: kiểm tra role='admin', status='active' & session_version.
 */
final class AdminMiddleware
{
    public function handle(): bool
    {
        Session::start();
        $userId = Session::get('user_id');
        $sessionVer = Session::get('session_version');

        if (!$userId) {
            return $this->deny(401, 'UNAUTHENTICATED', 'Vui lòng đăng nhập quản trị.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id, role, status, session_version FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int)$userId]);
        $user = $stmt->fetch();

        if (
            $user === false ||
            $user['role'] !== 'admin' ||
            $user['status'] !== 'active' ||
            (int)$user['session_version'] !== (int)$sessionVer
        ) {
            Session::destroy();
            return $this->deny(403, 'FORBIDDEN', 'Bạn không có quyền truy cập khu vực quản trị.');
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
        header('Location: ' . url('/admin/login'));
        return false;
    }
}
