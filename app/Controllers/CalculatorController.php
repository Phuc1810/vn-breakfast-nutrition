<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Services\NutritionRules;

/**
 * Trang Tính chỉ số cơ thể & Ngưỡng bữa sáng (G1 — /calculator).
 * Toàn bộ tính toán & lưu hồ sơ tạm của Guest chạy 100% cục bộ trên trình duyệt (0 dữ liệu sức khỏe gửi lên Server).
 */
final class CalculatorController extends Controller
{
    public function index(): void
    {
        Session::closeEarly();

        $this->render('pages/calculator', [
            'pageTitle'       => 'Tính ngưỡng bữa sáng — Bếp Sáng Việt',
            'pageDescription' => 'Tính BMR, TDEE, BMI và 6 chỉ số ngưỡng bữa sáng cá nhân hóa theo mục tiêu, 3 nhóm bệnh nền nhẹ và 11 mã dị ứng/không dung nạp — 100% cục bộ trên trình duyệt.',
            'activeNav'       => 'calculator',
            'allergens'       => config('allergens', []),
            'conditions'      => config('conditions', []),
            'rulesConfig'     => NutritionRules::toClientConfig(),
            'pageScripts'     => ['assets/js/pages/calculator.js'],
        ]);
    }
}
