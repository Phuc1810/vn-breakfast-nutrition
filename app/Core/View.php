<?php
declare(strict_types=1);

namespace App\Core;

/**
 * View renderer cho layout + partial + thông báo sự cố khẩn cấp (storage/notices.json).
 */
final class View
{
    private const ALLOWED_NOTICE_LEVELS = ['warning', 'danger', 'info'];

    public static function render(string $viewPath, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $viewFile = app_root('app/Views/' . ltrim($viewPath, '/') . '.php');
        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: {$viewPath}");
        }

        $data['emergencyNotice'] = self::loadActiveNotice();
        $data['csrfToken'] = Session::csrfToken();
        $data['pageDescription'] = (string)($data['pageDescription'] ?? config('default_meta_description', ''));

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string)ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = app_root('app/Views/' . ltrim($layout, '/') . '.php');
        if (!is_file($layoutFile)) {
            throw new \RuntimeException("Layout not found: {$layout}");
        }

        require $layoutFile;
    }

    public static function loadActiveNotice(): ?array
    {
        $path = app_root('storage/notices.json');
        if (!is_file($path)) {
            return null;
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        if (!is_array($decoded) || empty($decoded['active'])) {
            return null;
        }
        $message = trim((string)($decoded['message'] ?? ''));
        if ($message === '') {
            return null;
        }

        $rawLevel = strtolower(trim((string)($decoded['level'] ?? 'warning')));
        $level = in_array($rawLevel, self::ALLOWED_NOTICE_LEVELS, true) ? $rawLevel : 'warning';

        return [
            'active'      => true,
            'level'       => $level,
            'message'     => $message,
            'dismissible' => $level !== 'danger', // Mức danger (sự cố dị ứng) cố định không cho đóng
            'hash'        => substr(sha1($level . '|' . $message), 0, 12),
        ];
    }
}
