<?php
declare(strict_types=1);

/**
 * Các hàm tiện ích dùng chung trên toàn hệ thống (PROJECT_SPEC §10).
 */

function app_root(string $relative = ''): string
{
    $root = dirname(__DIR__, 2);
    return $relative === '' ? $root : $root . DIRECTORY_SEPARATOR . ltrim($relative, '/\\');
}

function config(?string $key = null, mixed $default = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require app_root('config/app.php');
    }

    if ($key === null) {
        return $cfg;
    }

    $segments = explode('.', $key);
    $value = $cfg;
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/**
 * Escape HTML an toàn chống XSS cho mọi output thông thường.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Chuẩn hóa chuỗi tìm kiếm không dấu tiếng Việt (bỏ dấu + đ -> d, viết thường).
 */
function normalizeSearchText(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
        'đ'=>'d',
    ];
    $normalized = strtr($text, $map);
    $normalized = preg_replace('/[^a-z0-9\s]+/', ' ', $normalized) ?? $normalized;
    return trim((string)(preg_replace('/\s+/', ' ', $normalized) ?? $normalized));
}

function formatNumber(float|int $number, int $decimals = 1): string
{
    if (floor((float)$number) == (float)$number) {
        return number_format((float)$number, 0, ',', '.');
    }
    return number_format((float)$number, $decimals, ',', '.');
}

function url(string $path = ''): string
{
    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($basePath === '/' || $basePath === '.') {
        $basePath = '';
    }
    $clean = '/' . ltrim($path, '/');
    return $basePath . ($clean === '/' ? '/' : $clean);
}

function asset(string $path): string
{
    return url(ltrim($path, '/'));
}

/**
 * Kiểm tra xem một mốc phát hành (1A, 1B, 2, 3) đã mở hay chưa để ẩn/hiện Navbar theo mốc.
 */
function isStageEnabled(string $requiredStage): bool
{
    $order = ['1A' => 1, '1B' => 2, '2' => 3, '3' => 4];
    $current = (string)config('stage', '1A');
    return ($order[$current] ?? 1) >= ($order[$requiredStage] ?? 99);
}
