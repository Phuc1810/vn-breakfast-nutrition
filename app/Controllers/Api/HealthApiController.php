<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Session;
use Database;

/**
 * Endpoint kiểm tra sức khỏe khung nền PHP 8.4 + MySQL + phiên bản dữ liệu.
 */
final class HealthApiController extends Controller
{
    public function check(): void
    {
        Session::closeEarly();

        $pdo = Database::connection();
        $datasetVersion = (int)$pdo->query('SELECT dataset_version FROM dataset_meta WHERE id = 1')->fetchColumn();
        $publishedDishes = (int)$pdo->query("SELECT COUNT(*) FROM dishes WHERE status = 'published'")->fetchColumn();

        $this->json(true, [
            'status'           => 'ok',
            'php_version'      => PHP_VERSION,
            'timezone'         => date_default_timezone_get(),
            'stage'            => config('stage'),
            'rules_version'    => config('rules_version'),
            'dataset_version'  => $datasetVersion,
            'published_dishes' => $publishedDishes,
        ], 'Hệ thống hoạt động bình thường.');
    }
}
