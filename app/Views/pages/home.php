<?php
declare(strict_types=1);
/** @var array<int, array<string, mixed>> $featuredDishes */
?>
<section class="py-5 border-bottom border-secondary">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark mb-3">Mốc 1A · 100% Miễn phí · Không cần đăng nhập</span>
                <h1 class="display-5 fw-bold mb-3">
                    Trợ Lý Dinh Dưỡng &amp; Kiểm Soát <span class="text-warning">Bữa Sáng Việt</span>
                </h1>
                <p class="lead text-light opacity-75 mb-4">
                    Tra cứu 6 chỉ số dinh dưỡng, tùy biến khẩu vị thực tế (*ít bánh, không húp nước dùng, ít sữa đặc*) và tối ưu bữa sáng trong chưa tới 30 giây.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= e(url('/calculator')) ?>" class="btn btn-warning fw-semibold px-4 min-touch d-inline-flex align-items-center">
                        <i class="fa-solid fa-calculator me-2"></i>Tính ngưỡng bữa sáng
                    </a>
                    <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-light px-4 min-touch d-inline-flex align-items-center">
                        <i class="fa-solid fa-magnifying-glass me-2"></i>Tra cứu món sáng
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card bg-black bg-opacity-50 border-secondary">
                    <div class="card-body">
                        <h2 class="h5 text-warning mb-3"><i class="fa-solid fa-bolt me-2"></i>Trạng thái khung nền PHP 8.4 MVC</h2>
                        <ul class="list-unstyled small mb-0 d-grid gap-2">
                            <li><i class="fa-solid fa-check text-success me-2"></i>PHP <strong><?= e(PHP_VERSION) ?></strong> · PSR-4 Autoload</li>
                            <li><i class="fa-solid fa-check text-success me-2"></i>MySQL PDO kết nối <code>breakfast_nutrition</code> thành công</li>
                            <li><i class="fa-solid fa-check text-success me-2"></i>Món đang công khai: <strong><?= count($featuredDishes) ?></strong> món mẫu</li>
                            <li><i class="fa-solid fa-check text-success me-2"></i>API sức khỏe: <a href="<?= e(url('/api/health')) ?>" class="link-warning">/api/health</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Món sáng Việt tiêu biểu trong kho dữ liệu</h2>
                <p class="text-secondary small mb-0">Dữ liệu đọc trực tiếp từ MySQL · Đánh giá theo ngưỡng 1 bữa sáng</p>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredDishes as $dish): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 bg-black bg-opacity-25 border-secondary text-light">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h3 class="h5 fw-bold mb-0 text-warning"><?= e((string)$dish['name_vi']) ?></h3>
                                <span class="badge bg-secondary text-uppercase"><?= e((string)$dish['dish_type']) ?></span>
                            </div>
                            <p class="small text-secondary mb-3"><?= e((string)$dish['serving_desc']) ?></p>
                            <div class="row g-2 small mt-auto pt-2 border-top border-secondary">
                                <div class="col-6">Calo: <strong><?= e(formatNumber((float)$dish['kcal'])) ?> kcal</strong></div>
                                <div class="col-6">Đạm: <strong style="color: var(--nutri-protein)"><?= e(formatNumber((float)$dish['protein_g'])) ?> g</strong></div>
                                <div class="col-6">Đường tự do: <strong style="color: var(--nutri-sugar)"><?= e(formatNumber((float)$dish['free_sugar_g'])) ?> g</strong></div>
                                <div class="col-6">Natri: <strong style="color: var(--nutri-sodium)"><?= e(formatNumber((int)$dish['sodium_mg'], 0)) ?> mg</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
