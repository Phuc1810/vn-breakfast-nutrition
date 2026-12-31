<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Dish;
use App\Services\NutritionRules;

final class HomeController extends Controller
{
    public function index(): void
    {
        Session::closeEarly();

        $featuredDishes = (new Dish())->getFeatured(6);

        $this->render('pages/home', [
            'pageTitle'       => 'Trang chủ — Trợ Lý Dinh Dưỡng Bữa Sáng Việt',
            'pageDescription' => 'Gợi ý bữa sáng Việt trong 10 giây, tra cứu 6 chỉ số dinh dưỡng chuẩn Viện Dinh dưỡng Quốc gia, tùy biến khẩu vị thực tế và cảnh báo dị ứng.',
            'activeNav'       => 'home',
            'featuredDishes'  => $featuredDishes,
            'hasMenus'        => isPageEnabled('menus'),
            'menusUrl'        => url('/menus'),
            'pageScripts'     => ['assets/js/pages/home.js'],
        ]);
    }

    public function about(): void
    {
        Session::closeEarly();
        $this->render('pages/about', [
            'pageTitle'         => 'Giới thiệu & Cẩm nang bữa sáng Việt — Bếp Sáng Việt',
            'pageDescription'   => 'Hiểu rõ 6 dưỡng chất cốt lõi, chỉ số đường huyết GI, công thức tính ngưỡng bữa sáng, 11 nhóm dị ứng và nguồn sao chiếu Viện Dinh dưỡng Quốc gia.',
            'activeNav'         => 'about',
            'useAdaptiveHeader' => true,
            'rulesConfig'       => NutritionRules::toClientConfig(),
            'allergens'         => config('allergens', []),
            'conditions'        => config('conditions', []),
            'policyVersion'     => (string)config('policy_version', '1.0'),
            'reportUrl'         => reportErrorUrl(),
            'pageScripts'       => ['assets/js/pages/about.js'],
        ]);
    }
}
