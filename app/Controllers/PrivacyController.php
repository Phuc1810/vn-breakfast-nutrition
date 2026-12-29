<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

/**
 * Trang Chính sách Quyền riêng tư & Xóa dữ liệu cục bộ (Task 1A.6 — G6).
 * Minh bạch phạm vi Guest (100% cục bộ) vs User (Mốc 1B: Luật 91/2025/QH15 & NĐ 356/2025/NĐ-CP).
 */
final class PrivacyController extends Controller
{
    public function index(): void
    {
        Session::closeEarly();

        $this->render('pages/privacy', [
            'pageTitle'       => 'Chính sách Quyền riêng tư — Bếp Sáng Việt',
            'pageDescription' => 'Chính sách bảo vệ dữ liệu cá nhân theo Luật 91/2025/QH15 & Nghị định 356/2025/NĐ-CP cho khách vãng lai (Guest 100% cục bộ) và người dùng Bếp Sáng Việt.',
            'activeNav'       => 'privacy',
            'policyVersion'   => (string)config('policy_version', '1.0'),
            'stage'           => (string)config('stage', '1A'),
            'reportUrl'       => reportErrorUrl(),
        ]);
    }
}
