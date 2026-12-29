<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Services\NutritionRules;

/**
 * Trang Phân tích Khay Bữa Sáng, Biểu đồ Macro Chart.js & Smart Swap 1 chạm (Task 1A.6 — G5).
 * Chỉ nhúng thư viện Chart.js trên riêng trang này để giữ nhẹ toàn bộ các trang còn lại.
 */
final class AnalysisController extends Controller
{
    private const string CHART_JS_CDN = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';

    public function index(): void
    {
        Session::closeEarly();

        $this->render('pages/analysis', [
            'pageTitle'        => 'Phân tích Khay Bữa Sáng & Smart Swap — Bếp Sáng Việt',
            'pageDescription'  => 'Phân tích 6 chỉ số dinh dưỡng, biểu đồ Macro, cảnh báo an toàn dị ứng/bệnh nền ưu tiên cao nhất và gợi ý tối ưu Smart Swap 1 chạm.',
            'activeNav'        => 'analysis',
            'rulesConfig'      => NutritionRules::toClientConfig(),
            'allergens'        => config('allergens', []),
            'conditions'       => config('conditions', []),
            'qualitativeRisks' => NutritionRules::qualitativeRisks(),
            'stage1BEnabled'   => isStageEnabled('1B'),
            'menusUrl'         => url('/menus'),
            'calculatorUrl'    => url('/calculator'),
            'externalScripts'  => [self::CHART_JS_CDN],
            'pageScripts'      => ['assets/js/pages/analysis.js'],
        ]);
    }
}
