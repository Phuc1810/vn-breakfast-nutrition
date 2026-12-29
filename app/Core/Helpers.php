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
 * Chuẩn hóa chuỗi tìm kiếm không dấu tiếng Việt (chuẩn hóa Unicode NFC, bỏ dấu + đ -> d, viết thường).
 */
function normalizeSearchText(string $text): string
{
    if (class_exists(\Normalizer::class)) {
        $nfc = \Normalizer::normalize($text, \Normalizer::FORM_C);
        if (is_string($nfc)) {
            $text = $nfc;
        }
    }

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
    // Loại bỏ dấu tổ hợp còn sót nếu môi trường không bật extension intl
    $normalized = preg_replace('/\p{Mn}+/u', '', $normalized) ?? $normalized;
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
 * Kiểm tra xem một mốc phát hành (1A, 1B, 2, 3) đã mở hay chưa.
 */
function isStageEnabled(string $requiredStage): bool
{
    $order = ['1A' => 1, '1B' => 2, '2' => 3, '3' => 4];
    $current = (string)config('stage', '1A');
    return ($order[$current] ?? 1) >= ($order[$requiredStage] ?? 99);
}

/**
 * Kiểm tra xem một trang đã có route thật và được bật trên UI hay chưa (chống link chết 404).
 */
function isPageEnabled(string $pageKey): bool
{
    $enabled = config('enabled_pages', []);
    return is_array($enabled) && in_array($pageKey, $enabled, true);
}

/**
 * Lấy metadata (label, kind, note) của 1 trong 11 mã dị ứng / không dung nạp chuẩn.
 *
 * @return array{label:string,kind:string,note:string}|null
 */
function allergenMeta(string $code): ?array
{
    $all = config('allergens', []);
    if (!is_array($all) || !isset($all[$code]) || !is_array($all[$code])) {
        return null;
    }
    return $all[$code];
}

/**
 * Tạo liên kết Báo sai số / Dị ứng nhanh ở Mốc 1A.
 * Hỗ trợ cả Google Form có placeholder {dish_name} lẫn mailto:.
 */
function reportErrorUrl(?string $dishName = null): string
{
    $base = trim((string)config('report_error_url', ''));
    if ($base === '') {
        return '';
    }

    $dish = trim((string)$dishName);

    if (str_contains($base, '{dish_name}')) {
        return str_replace('{dish_name}', rawurlencode($dish), $base);
    }

    if ($dish === '') {
        return $base;
    }

    if (stripos($base, 'mailto:') === 0) {
        if (stripos($base, 'subject=') !== false) {
            return $base . rawurlencode(' - ' . $dish);
        }
        $sep = str_contains($base, '?') ? '&' : '?';
        return $base . $sep . 'subject=' . rawurlencode('Báo sai số dinh dưỡng - ' . $dish);
    }

    $sep = str_contains($base, '?') ? '&' : '?';
    return $base . $sep . 'dish=' . rawurlencode($dish);
}

/**
 * Trả về đường dẫn ảnh món ăn hợp lệ dưới public/ hoặc fallback về dish-placeholder.png.
 */
function dishImageUrl(?string $imageUrl = null): string
{
    $placeholder = (string)config('upload.placeholder', 'assets/img/dish-placeholder.png');
    $clean = ltrim(str_replace('\\', '/', trim((string)$imageUrl)), '/');

    if ($clean === '' || str_contains($clean, '..')) {
        return asset($placeholder);
    }

    $diskPath = app_root('public/' . $clean);
    if (is_file($diskPath)) {
        return asset($clean);
    }

    return asset($placeholder);
}
