<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Dish;
use App\Services\NutritionRules;

/**
 * Từ điển Dinh dưỡng (/menus) & Trang Chi tiết Món chuẩn SEO (/menus/{slug}) — G3.
 */
final class MenuController extends Controller
{
    public function index(): void
    {
        Session::closeEarly();

        $catalog = (new Dish())->getPublishedCatalog();

        $this->render('pages/menus', [
            'pageTitle'        => 'Từ điển món sáng Việt — Bếp Sáng Việt',
            'pageDescription'  => 'Tra cứu 6 chỉ số dinh dưỡng bữa sáng Việt, lọc theo vùng miền, chỉ số đường huyết GI, 3 bệnh nền nhẹ, 11 nhóm dị ứng và tùy biến khẩu vị real-time.',
            'activeNav'        => 'menus',
            'useAdaptiveHeader' => true,
            'initialDishes'    => $catalog['dishes'],
            'allergens'        => config('allergens', []),
            'conditions'       => config('conditions', []),
            'qualitativeRisks' => config('qualitative_risks', []),
            'rulesConfig'      => NutritionRules::toClientConfig(),
            'reportErrorBase'  => (string)config('report_error_url', ''),
            'pageScripts'      => ['assets/js/pages/menus.js'],
        ]);
    }

    public function show(string $slug): void
    {
        Session::closeEarly();

        $dishModel = new Dish();
        $dish = $dishModel->findPublishedBySlug($slug);

        if ($dish === null) {
            http_response_code(404);
            $this->render('pages/404', [
                'pageTitle'       => '404 — Không tìm thấy món ăn',
                'pageDescription' => 'Món sáng bạn tìm kiếm không tồn tại hoặc hiện không còn hiển thị.',
                'activeNav'       => 'menus',
            ]);
            return;
        }

        $nameVi = (string)$dish['name_vi'];
        $servingDesc = (string)$dish['serving_desc'];
        $metaDesc = sprintf(
            '%s (%s): %s kcal, %sg đạm, %sg carb, %sg chất béo, %sg đường tự do, %dmg natri. Tùy biến khẩu vị và kiểm tra dị ứng chuẩn Viện Dinh dưỡng.',
            $nameVi,
            $servingDesc,
            formatNumber((float)$dish['kcal']),
            formatNumber((float)$dish['protein_g']),
            formatNumber((float)$dish['carb_g']),
            formatNumber((float)$dish['fat_g']),
            formatNumber((float)$dish['free_sugar_g']),
            (int)$dish['sodium_mg']
        );

        $relatedDishes = $dishModel->getRelatedByCategory((string)$dish['category'], (int)$dish['id'], 3);

        $this->render('pages/dish-detail', [
            'pageTitle'        => $nameVi . ' bao nhiêu calo? Dinh dưỡng & Tùy biến — Bếp Sáng Việt',
            'pageDescription'  => $metaDesc,
            'activeNav'        => 'menus',
            'dish'             => $dish,
            'relatedDishes'    => $relatedDishes,
            'allergens'        => config('allergens', []),
            'conditions'       => config('conditions', []),
            'qualitativeRisks' => config('qualitative_risks', []),
            'rulesConfig'      => NutritionRules::toClientConfig(),
            'reportUrl'        => reportErrorUrl($nameVi),
            'pageScripts'      => ['assets/js/pages/dish-detail.js'],
        ]);
    }
}
