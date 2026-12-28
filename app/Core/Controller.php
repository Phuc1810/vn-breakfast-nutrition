<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Base Controller chuẩn hóa phản hồi HTML và REST JSON (PROJECT_SPEC §9.1).
 */
abstract class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        View::render($view, $data, $layout);
    }

    /**
     * Chuẩn phản hồi JSON thống nhất: { success, data, message, errors }.
     */
    protected function json(
        bool $success,
        mixed $data = null,
        string $message = '',
        array $errors = [],
        int $status = 200
    ): void {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => $success,
            'data'    => $data,
            'message' => $message,
            'errors'  => empty($errors) ? new \stdClass() : $errors,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function jsonError(string $code, string $message, int $status = 400, array $extraErrors = []): void
    {
        $errors = array_merge(['code' => $code], $extraErrors);
        $this->json(false, null, $message, $errors, $status);
    }

    protected function getJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function redirect(string $path, int $status = 302): void
    {
        http_response_code($status);
        header('Location: ' . url($path));
        exit;
    }
}
