<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Dish;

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
            'pageTitle'       => 'Giới thiệu & Minh bạch nguồn — Bếp Sáng Việt',
            'pageDescription' => 'Minh bạch phương pháp tính dinh dưỡng, nguồn sao chiếu Viện Dinh dưỡng Quốc gia & USDA và tuyên bố miễn trừ y tế.',
            'activeNav'       => 'about',
        ]);
    }

    public function privacy(): void
    {
        Session::closeEarly();
        $this->render('pages/privacy', [
            'pageTitle'       => 'Chính sách Quyền riêng tư — Bếp Sáng Việt',
            'pageDescription' => 'Chính sách bảo vệ dữ liệu cá nhân & quyền riêng tư cho khách vãng lai (Guest 100% cục bộ) và người dùng Bếp Sáng Việt.',
            'activeNav'       => 'privacy',
        ]);
    }
}
