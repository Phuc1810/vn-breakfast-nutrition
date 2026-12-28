<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use Database;

final class HomeController extends Controller
{
    public function index(): void
    {
        Session::closeEarly();

        $pdo = Database::connection();
        $stmt = $pdo->query("
            SELECT id, slug, name_vi, category, dish_type, kcal, protein_g, free_sugar_g, sodium_mg, image_url, serving_desc
            FROM dishes
            WHERE status = 'published'
            ORDER BY id ASC
            LIMIT 6
        ");
        $featuredDishes = $stmt->fetchAll();

        $this->render('pages/home', [
            'pageTitle'      => 'Trang chủ — Trợ Lý Dinh Dưỡng Bữa Sáng Việt',
            'activeNav'      => 'home',
            'featuredDishes' => $featuredDishes,
        ]);
    }

    public function about(): void
    {
        Session::closeEarly();
        $this->render('pages/about', [
            'pageTitle' => 'Giới thiệu & Minh bạch nguồn — Bếp Sáng Việt',
            'activeNav' => 'about',
        ]);
    }

    public function privacy(): void
    {
        Session::closeEarly();
        $this->render('pages/privacy', [
            'pageTitle' => 'Chính sách Quyền riêng tư — Bếp Sáng Việt',
            'activeNav' => 'privacy',
        ]);
    }
}
