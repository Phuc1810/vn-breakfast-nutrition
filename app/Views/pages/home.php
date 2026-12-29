<?php
declare(strict_types=1);
/** @var array<int, array<string, mixed>> $featuredDishes */
$hasCalculator = isPageEnabled('calculator');
$hasMenus = isPageEnabled('menus');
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
                    Tra cứu 6 chỉ số dinh dưỡng, tùy biến khẩu vị thực tế (<em>ít bánh, không húp nước dùng, ít sữa đặc</em>) và tối ưu bữa sáng trong chưa tới 30 giây.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($hasCalculator): ?>
                        <a href="<?= e(url('/calculator')) ?>" class="btn btn-warning fw-semibold px-4 min-touch d-inline-flex align-items-center">
                            <i class="fa-solid fa-calculator me-2" aria-hidden="true"></i>Tính ngưỡng bữa sáng
                        </a>
                    <?php endif; ?>
                    <?php if ($hasMenus): ?>
                        <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-light px-4 min-touch d-inline-flex align-items-center">
                            <i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>Tra cứu món sáng
                        </a>
                    <?php endif; ?>
                    <?php if (!$hasCalculator && !$hasMenus): ?>
                        <a href="<?= e(url('/about')) ?>" class="btn btn-warning fw-semibold px-4 min-touch d-inline-flex align-items-center">
                            <i class="fa-solid fa-circle-info me-2" aria-hidden="true"></i>Minh bạch nguồn dữ liệu
                        </a>
                        <a href="<?= e(url('/privacy')) ?>" class="btn btn-outline-light px-4 min-touch d-inline-flex align-items-center">
                            <i class="fa-solid fa-shield-halved me-2" aria-hidden="true"></i>Chính sách quyền riêng tư
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card bg-black bg-opacity-50 border-secondary">
                    <div class="card-body">
                        <h2 class="h5 text-warning mb-3"><i class="fa-solid fa-bolt me-2" aria-hidden="true"></i>Trạng thái khung nền PHP 8.4 MVC</h2>
                        <ul class="list-unstyled small mb-0 d-grid gap-2">
                            <li><i class="fa-solid fa-check nutri-text-safe me-2" aria-hidden="true"></i>PHP <strong><?= e(PHP_VERSION) ?></strong> · PSR-4 Autoload</li>
                            <li><i class="fa-solid fa-check nutri-text-safe me-2" aria-hidden="true"></i>MySQL PDO kết nối <code>breakfast_nutrition</code> thành công</li>
                            <li><i class="fa-solid fa-check nutri-text-safe me-2" aria-hidden="true"></i>Món đang công khai: <strong><?= count($featuredDishes) ?></strong> món mẫu</li>
                            <li><i class="fa-solid fa-check nutri-text-safe me-2" aria-hidden="true"></i>API sức khỏe: <a href="<?= e(url('/api/health')) ?>" class="link-warning">/api/health</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" data-reveal-section>
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Món sáng Việt tiêu biểu trong kho dữ liệu</h2>
                <p class="text-secondary small mb-0">Dữ liệu đọc trực tiếp từ MySQL · Đánh giá theo ngưỡng 1 bữa sáng</p>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredDishes as $index => $dish): ?>
                <?php
                    $delayClass = 'reveal-delay-' . (($index % 4) + 1);
                    $thumbUrl = dishImageUrl(isset($dish['image_url']) ? (string)$dish['image_url'] : null);
                ?>
                <div class="col-md-6 col-lg-4 reveal-from-up <?= e($delayClass) ?>">
                    <div class="card h-100 bg-black bg-opacity-25 border-secondary text-light overflow-hidden">
                        <div class="dish-card-media">
                            <img
                                src="<?= e($thumbUrl) ?>"
                                alt="<?= e((string)$dish['name_vi']) ?>"
                                loading="lazy"
                                data-fallback-dish
                            >
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h3 class="h5 fw-bold mb-0 text-warning"><?= e((string)$dish['name_vi']) ?></h3>
                                <span class="badge bg-secondary text-uppercase"><?= e((string)$dish['dish_type']) ?></span>
                            </div>
                            <p class="small text-secondary mb-3"><?= e((string)$dish['serving_desc']) ?></p>
                            <div class="row g-2 small mt-auto pt-2 border-top border-secondary">
                                <div class="col-6">Calo: <strong><?= e(formatNumber((float)$dish['kcal'])) ?> kcal</strong></div>
                                <div class="col-6">Đạm: <strong class="nutri-text-protein"><?= e(formatNumber((float)$dish['protein_g'])) ?> g</strong></div>
                                <div class="col-6">Đường tự do: <strong class="nutri-text-sugar"><?= e(formatNumber((float)$dish['free_sugar_g'])) ?> g</strong></div>
                                <div class="col-6">Natri: <strong class="nutri-text-sodium"><?= e(formatNumber((int)$dish['sodium_mg'], 0)) ?> mg</strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
