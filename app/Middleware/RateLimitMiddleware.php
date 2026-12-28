<?php
declare(strict_types=1);

namespace App\Middleware;

use Database;

/**
 * Giới hạn tốc độ nguyên tử dựa trên bảng rate_limits (DATABASE_DESIGN §6.1 #1).
 * Tách placeholder :window_sec_1 và :window_sec_2 tương thích EMULATE_PREPARES = false.
 */
final class RateLimitMiddleware
{
    public function __construct(
        private readonly string $scope = 'general',
        private readonly int $maxHits = 60,
        private readonly int $windowSeconds = 60
    ) {
    }

    public function handle(): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $rateKey = substr($this->scope . ':ip:' . $ip, 0, 120);

        return self::checkAndHit($rateKey, $this->maxHits, $this->windowSeconds);
    }

    /**
     * Helper dùng lại được cho rate-limit 2 tầng (cặp email+IP chặt + trần lỏng riêng email / IP).
     */
    public static function checkAndHit(string $rateKey, int $maxHits, int $windowSeconds): bool
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            INSERT INTO rate_limits (rate_key, window_start, hit_count, expires_at)
            VALUES (:key, NOW(), 1, DATE_ADD(NOW(), INTERVAL :window_sec_1 SECOND))
            ON DUPLICATE KEY UPDATE
                hit_count    = IF(expires_at <= NOW(), 1, hit_count + 1),
                window_start = IF(expires_at <= NOW(), NOW(), window_start),
                expires_at   = IF(expires_at <= NOW(), DATE_ADD(NOW(), INTERVAL :window_sec_2 SECOND), expires_at)
        ");
        $stmt->execute([
            ':key'          => substr($rateKey, 0, 120),
            ':window_sec_1' => $windowSeconds,
            ':window_sec_2' => $windowSeconds,
        ]);

        $sel = $pdo->prepare('SELECT hit_count FROM rate_limits WHERE rate_key = :key LIMIT 1');
        $sel->execute([':key' => substr($rateKey, 0, 120)]);
        $hits = (int)$sel->fetchColumn();

        if ($hits > $maxHits) {
            http_response_code(429);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'data'    => null,
                'message' => 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.',
                'errors'  => ['code' => 'RATE_LIMITED'],
            ], JSON_UNESCAPED_UNICODE);
            return false;
        }

        return true;
    }
}
