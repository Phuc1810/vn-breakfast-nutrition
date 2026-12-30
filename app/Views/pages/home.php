<?php
declare(strict_types=1);
/**
 * Trang chủ — Bếp Sáng Việt (DESIGN.md: "Tạp Chí Dinh Dưỡng Sáng Ấm" — Warm Parchment)
 *
 * @var array<int, array<string, mixed>> $featuredDishes
 * @var bool $hasMenus
 * @var string $menusUrl
 */
$hasCalculator = isPageEnabled('calculator');
$hasMenus = $hasMenus ?? isPageEnabled('menus');
$hasAnalysis = isPageEnabled('analysis');
$menusUrl = $menusUrl ?? url('/menus');
$homeWidgetCfg = json_encode([
    'menusEnabled' => $hasMenus,
    'menusUrl'     => $menusUrl,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$regionLabels = [
    'north'      => 'Miền Bắc',
    'central'    => 'Miền Trung',
    'south'      => 'Miền Nam',
    'nationwide' => 'Toàn quốc',
];

$dishTypeLabels = [
    'soup'  => 'Món nước',
    'dry'   => 'Món khô',
    'drink' => 'Đồ uống',
];
?>

<!-- HERO & WIDGET GỢI Ý NHANH 10 GIÂY (G2) — NỀN PARCHMENT ẤM -->
<section class="bsv-hero-section py-5">
    <div class="container py-lg-3">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6">
                <h1 class="bsv-hero-title mb-3">
                    Trợ lý kiểm soát <em>bữa sáng Việt</em> chuẩn xác
                </h1>
                <p class="bsv-hero-lead mb-4">
                    Tra cứu 6 chỉ số dinh dưỡng sao chiếu từ <strong>Viện Dinh dưỡng Quốc gia</strong>, tùy biến khẩu vị thực tế ngoài quán (<em>ít bánh, không húp hết nước dùng, ít sữa đặc</em>) và tối ưu bữa sáng trong chưa tới 30 giây — 100% miễn phí, không cần đăng nhập.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <?php if ($hasMenus): ?>
                        <a href="<?= e(url('/menus')) ?>" class="btn btn-warning px-4 min-touch d-inline-flex align-items-center justify-content-center gap-2">
                            <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                            <span>Tra cứu 55 món sáng</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($hasCalculator): ?>
                        <a href="<?= e(url('/calculator')) ?>" class="btn btn-outline-warning px-4 min-touch d-inline-flex align-items-center justify-content-center gap-2">
                            <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                            <span>Tính ngưỡng cá nhân</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= e(url('/about')) ?>" class="btn btn-outline-warning px-4 min-touch d-inline-flex align-items-center justify-content-center gap-2">
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            <span>Minh bạch nguồn dữ liệu</span>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Dòng tóm tắt ngăn cách bằng dấu chấm Terracotta theo nhịp DESIGN.md -->
                <div class="bsv-inline-facts small bsv-muted-ink">
                    <span>Guest 100% cục bộ trên trình duyệt</span>
                    <span class="bsv-dot-sep" aria-hidden="true">·</span>
                    <span>11 nhóm dị ứng &amp; không dung nạp</span>
                    <span class="bsv-dot-sep" aria-hidden="true">·</span>
                    <span>3 bệnh nền nhẹ</span>
                </div>
            </div>

            <!-- WIDGET GỢI Ý NHANH 10 GIÂY (G2 — KHÔNG GẮN TÌNH TRẠNG SỨC KHỎE LÊN URL QUERY) -->
            <div class="col-lg-6" x-data="homeQuickFilter(<?= e((string)$homeWidgetCfg) ?>)">
                <div class="bsv-surface-card p-3 p-sm-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 bsv-ink fw-semibold mb-0">
                            <i class="fa-solid fa-wand-magic-sparkles bsv-accent-ink me-2" aria-hidden="true"></i>Gợi ý bữa sáng nhanh trong 10 giây
                        </h2>
                        <span class="badge badge-nutri-safe small">
                            <i class="fa-solid fa-lock" aria-hidden="true"></i>Riêng tư 100%
                        </span>
                    </div>

                    <div class="d-grid gap-3">
                        <!-- 1. Mục tiêu sáng -->
                        <div>
                            <div class="small bsv-muted-ink fw-semibold mb-2">1. Mục tiêu sáng nay của bạn?</div>
                            <div class="d-flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="goal === 'balanced' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="goal = 'balanced'"
                                >Cân bằng</button>
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="goal === 'high_protein' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="goal = 'high_protein'"
                                >Giàu đạm</button>
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="goal === 'low_sugar' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="goal = 'low_sugar'"
                                >Ít đường / Tỉnh táo</button>
                            </div>
                        </div>

                        <!-- 2. Thời gian ăn -->
                        <div>
                            <div class="small bsv-muted-ink fw-semibold mb-2">2. Thời gian bạn đang có?</div>
                            <div class="d-flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="time === 'any' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="time = 'any'"
                                >Thoải mái</button>
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="time === 'fast' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="time = 'fast'"
                                >Gấp (≤ 10 phút)</button>
                            </div>
                        </div>

                        <!-- 3. Tình trạng bụng -->
                        <div>
                            <div class="small bsv-muted-ink fw-semibold mb-2">3. Tình trạng bụng / dạ dày?</div>
                            <div class="d-flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="stomach === 'normal' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="stomach = 'normal'"
                                >Bình thường</button>
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="stomach === 'stomach' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="stomach = 'stomach'"
                                >Êm dạ dày</button>
                                <button
                                    type="button"
                                    class="btn btn-sm min-touch px-3"
                                    :class="stomach === 'light' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="stomach = 'light'"
                                >Nhẹ bụng</button>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn btn-warning w-100 min-touch d-inline-flex align-items-center justify-content-center gap-2"
                            @click="submit()"
                        >
                            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                            <span>Gợi ý ngay</span>
                        </button>
                    </div>

                    <!-- Kết quả lọc tức thì (fallback khi /menus chưa mở) -->
                    <template x-if="showPreview">
                        <div class="mt-3 pt-3 bsv-divider-top">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold bsv-accent-ink" x-text="previewExact ? 'Món khớp tiêu chí của bạn:' : 'Gợi ý gần nhất với tiêu chí:'"></span>
                                <button type="button" class="btn btn-link btn-sm bsv-muted-ink min-touch p-0 px-2 text-decoration-none" @click="showPreview = false">Thu gọn</button>
                            </div>

                            <template x-if="previewDishes.length === 0">
                                <p class="small bsv-muted-ink mb-0">Đang tải danh mục món ăn, vui lòng thử bấm lại sau giây lát.</p>
                            </template>

                            <div class="d-grid gap-2" x-show="previewDishes.length > 0">
                                <template x-for="d in previewDishes" :key="d.id">
                                    <div class="bsv-parchment-panel d-flex align-items-center justify-content-between gap-2 p-2">
                                        <div class="min-w-0">
                                            <div class="small fw-semibold bsv-ink text-truncate" x-text="d.name_vi"></div>
                                            <div class="bsv-serving-caption bsv-tabular">
                                                <span class="bsv-ink fw-semibold" x-text="d.kcal + ' kcal'"></span> ·
                                                <span class="nutri-text-protein fw-semibold" x-text="d.protein_g + 'g đạm'"></span> ·
                                                <span class="nutri-text-sugar fw-semibold" x-text="d.free_sugar_g + 'g đường'"></span> ·
                                                <span class="nutri-text-sodium fw-semibold" x-text="d.sodium_mg + 'mg Na'"></span>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            class="btn btn-outline-warning btn-sm flex-shrink-0 min-touch px-3 fw-semibold"
                                            @click="addSuggestedToTray(d.id)"
                                            x-text="addedDishId === d.id ? 'Đã thêm ✓' : '+ Khay'"
                                        ></button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- NGUYÊN TẮC ƯU TIÊN AN TOÀN DỊ ỨNG & KIỂM SOÁT BỮA SÁNG — NỀN AGED PAPER XEN KẼ -->
<section class="bsv-aged-section py-5" data-reveal-section>
    <div class="container py-lg-2">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-6">
                <h2 class="bsv-section-heading mb-3">
                    An toàn dị ứng luôn đi trước <em>Điểm cân bằng</em>
                </h2>
                <p class="bsv-body-ink mb-3" style="max-width: 58ch;">
                    Không giống ứng dụng chỉ đếm Calo, Bếp Sáng Việt tách rạch ròi giữa <strong>mức an toàn dị ứng/bệnh nền</strong> và <strong>điểm cân bằng 6 chỉ số</strong> để bạn không bao giờ chọn nhầm món xung đột dù món đó có điểm dinh dưỡng cao.
                </p>
                <ul class="list-unstyled d-grid gap-2 small mb-4">
                    <li class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-sliders bsv-accent-ink mt-1 flex-shrink-0" aria-hidden="true"></i>
                        <span class="bsv-body-ink"><strong>Tùy biến đúng khẩu vị quán Việt:</strong> chọn <em>không húp hết nước dùng</em>, <em>ít bánh phở</em>, <em>giảm sữa đặc</em> để thấy ngay lượng Natri &amp; Đường giảm tức thì.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles bsv-accent-ink mt-1 flex-shrink-0" aria-hidden="true"></i>
                        <span class="bsv-body-ink"><strong>Smart Swap 1 chạm + Hoàn tác:</strong> đề xuất phương án giảm ≥ 15% chỉ số vượt ngưỡng mà không làm phát sinh cảnh báo Đỏ hay xung đột dị ứng mới.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-book-open bsv-accent-ink mt-1 flex-shrink-0" aria-hidden="true"></i>
                        <span class="bsv-body-ink"><strong>Minh bạch 100%:</strong> mọi số liệu sao chiếu từ Viện Dinh dưỡng Quốc gia &amp; USDA, kèm rõ khẩu phần tham chiếu bên dưới từng chỉ số.</span>
                    </li>
                </ul>
                <?php if ($hasAnalysis): ?>
                    <a href="<?= e(url('/analysis')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center gap-2 px-4">
                        <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                        <span>Mở trang Phân tích Khay sáng</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Minh họa trực quan Quy tắc Safety-First Priority: Banner Đỏ ĐỨNG TRÊN Vòng Điểm -->
            <div class="col-lg-6">
                <div class="bsv-parchment-card p-3 p-sm-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 small">
                        <span class="fw-semibold bsv-ink">Ví dụ ưu tiên thị giác trên trang Phân tích</span>
                        <span class="bsv-muted-ink">Minh họa quy tắc</span>
                    </div>

                    <!-- 1. Banner cảnh báo Đỏ luôn đứng TRÊN cùng -->
                    <div class="bsv-safety-banner-red p-3 mb-3" role="note">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge badge-nutri-danger small">
                                <i class="fa-solid fa-ban" aria-hidden="true"></i>Cảnh báo Đỏ · Ưu tiên số 1
                            </span>
                        </div>
                        <p class="small fw-semibold mb-1">
                            Khay chứa chất dị ứng đã khai (VD: Đậu phộng trong Mì Quảng)
                        </p>
                        <p class="bsv-serving-caption mb-0">
                            <i class="fa-solid fa-store-slash me-1" aria-hidden="true"></i>Quán ăn có thể dùng chung dụng cụ chế biến — hãy hỏi trực tiếp người bán trước khi ăn.
                        </p>
                    </div>

                    <!-- 2. Vòng Điểm Cân Bằng đứng DƯỚI & tắt lời khen -->
                    <div class="bsv-aged-panel p-3 d-flex align-items-center gap-3">
                        <div class="bsv-score-ring-sm bsv-tabular bsv-mono" aria-hidden="true">
                            <span class="fw-bold bsv-ink lh-1">92</span>
                            <span class="bsv-metric-label">/ 100</span>
                        </div>
                        <div class="min-w-0">
                            <div class="small fw-semibold bsv-ink mb-1">Điểm cân bằng dinh dưỡng (độc lập với cảnh báo trên)</div>
                            <p class="bsv-serving-caption mb-0">
                                Kể cả khi đạt 92/100 điểm dinh dưỡng, hệ thống vẫn <strong>tắt hoàn toàn lời khen</strong> và giữ Banner Đỏ lên đầu để bảo vệ người dị ứng.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LƯỚI 6 MÓN SÁNG TIÊU BIỂU (SSR SEO — CHUẨN DESIGN.md WARM PARCHMENT DISH CARD) -->
<section class="py-5" data-reveal-section x-data="{ addedId: null }">
    <div class="container py-lg-2">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <h2 class="bsv-section-heading mb-1">Món sáng Việt <em>tiêu biểu</em> trong kho dữ liệu</h2>
                <p class="bsv-muted-ink small mb-0">
                    Đánh giá sơ bộ theo ngưỡng mặc định 1 bữa sáng (<span class="bsv-mono bsv-tabular bsv-ink">500 kcal · ≤ 10g đường · ≤ 600mg Natri</span>)
                </p>
            </div>
            <?php if ($hasMenus): ?>
                <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center justify-content-center gap-2 px-4">
                    <span>Xem đủ 55 món 3 miền</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredDishes as $index => $dish): ?>
                <?php
                    $delayClass = 'reveal-delay-' . (($index % 4) + 1);
                    $thumbUrl = (string)($dish['image_src'] ?? dishImageUrl(isset($dish['image_url']) ? (string)$dish['image_url'] : null));
                    $dishId = (int)$dish['id'];
                    $dishDetailUrl = $hasMenus ? url('/menus/' . rawurlencode((string)$dish['slug'])) : '';
                    $regionCode = (string)($dish['region'] ?? 'nationwide');
                    $typeCode = (string)($dish['dish_type'] ?? 'dry');
                    $regionText = $regionLabels[$regionCode] ?? 'Toàn quốc';
                    $typeText = $dishTypeLabels[$typeCode] ?? 'Món sáng';
                    $kcalVal = (float)$dish['kcal'];
                    $proVal = (float)$dish['protein_g'];
                    $sugarVal = (float)$dish['free_sugar_g'];
                    $sodiumVal = (int)$dish['sodium_mg'];
                    $tagsList = is_array($dish['tags_json'] ?? null) ? $dish['tags_json'] : [];
                    $hasCaffeine = in_array('caffeine', $tagsList, true);

                    // Quy tắc huy hiệu SSR trung thực (PROJECT_SPEC §2 #7 & DESIGN.md):
                    // Không hiển thị Xanh khi khách chưa khai dị ứng
                    if ($sodiumVal > 900 || $sugarVal > 15.0 || $kcalVal > 750.0) {
                        $badgeClass = 'badge-nutri-danger';
                        $badgeIcon = 'fa-triangle-exclamation';
                        $badgeLabel = $sodiumVal > 900 ? 'Natri cao (>150%)' : ($sugarVal > 15.0 ? 'Đường cao (>150%)' : 'Calo cao');
                    } elseif ($sodiumVal > 600 || $sugarVal > 10.0 || $kcalVal > 500.0) {
                        $badgeClass = 'badge-nutri-warn';
                        $badgeIcon = 'fa-circle-exclamation';
                        $badgeLabel = 'Cần cân nhắc';
                    } else {
                        $badgeClass = 'badge-nutri-warn';
                        $badgeIcon = 'fa-circle-info';
                        $badgeLabel = 'Chưa kiểm dị ứng';
                    }
                ?>
                <div class="col-md-6 col-lg-4 reveal-from-up <?= e($delayClass) ?>">
                    <article class="bsv-dish-card h-100 d-flex flex-column">
                        <div class="dish-card-media">
                            <?php if ($dishDetailUrl !== ''): ?>
                                <a href="<?= e($dishDetailUrl) ?>" aria-label="Xem chi tiết <?= e((string)$dish['name_vi']) ?>">
                                    <img
                                        src="<?= e($thumbUrl) ?>"
                                        alt="<?= e((string)$dish['name_vi']) ?>"
                                        loading="lazy"
                                        data-fallback-dish
                                    >
                                </a>
                            <?php else: ?>
                                <img
                                    src="<?= e($thumbUrl) ?>"
                                    alt="<?= e((string)$dish['name_vi']) ?>"
                                    loading="lazy"
                                    data-fallback-dish
                                >
                            <?php endif; ?>
                        </div>

                        <div class="p-3 p-sm-4 d-flex flex-column flex-grow-1">
                            <!-- Hàng meta: Loại + Miền | Badge an toàn luôn kèm icon + nhãn chữ -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small bsv-muted-ink">
                                    <?= e($typeText) ?> <span class="bsv-accent-ink" aria-hidden="true">·</span> <?= e($regionText) ?>
                                </span>
                                <span class="badge <?= e($badgeClass) ?> small">
                                    <i class="fa-solid <?= e($badgeIcon) ?>" aria-hidden="true"></i>
                                    <span><?= e($badgeLabel) ?></span>
                                </span>
                            </div>

                            <!-- Tên món -->
                            <h3 class="h5 fw-semibold mb-2 bsv-ink">
                                <?php if ($dishDetailUrl !== ''): ?>
                                    <a href="<?= e($dishDetailUrl) ?>" class="bsv-dish-title-link"><?= e((string)$dish['name_vi']) ?></a>
                                <?php else: ?>
                                    <?= e((string)$dish['name_vi']) ?>
                                <?php endif; ?>
                            </h3>

                            <?php if ($hasCaffeine): ?>
                                <p class="small bsv-accent-ink mb-2">
                                    <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>Nên dùng kèm món ăn nếu bạn đau dạ dày.
                                </p>
                            <?php endif; ?>

                            <!-- 4 chỉ số cốt lõi (Quy tắc 30 giây, tabular-nums, 2x2 trên mobile 375px -> 4 cột từ sm) -->
                            <div class="bsv-dish-metrics p-2 mb-2 mt-auto">
                                <div class="row g-2 text-center small bsv-tabular">
                                    <div class="col-6 col-sm-3">
                                        <div class="bsv-metric-label">Calo</div>
                                        <strong class="bsv-ink"><?= e(formatNumber($kcalVal)) ?></strong>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <div class="bsv-metric-label">Đạm</div>
                                        <strong class="nutri-text-protein"><?= e(formatNumber($proVal)) ?>g</strong>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <div class="bsv-metric-label">Đường</div>
                                        <strong class="nutri-text-sugar"><?= e(formatNumber($sugarVal)) ?>g</strong>
                                    </div>
                                    <div class="col-6 col-sm-3">
                                        <div class="bsv-metric-label">Natri</div>
                                        <strong class="nutri-text-sodium"><?= e(formatNumber($sodiumVal, 0)) ?>mg</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Minh bạch khẩu phần tham chiếu đặt ngay dưới con số dinh dưỡng -->
                            <p class="bsv-serving-caption mb-3">
                                <i class="fa-solid fa-scale-balanced me-1" aria-hidden="true"></i>
                                Ước tính cho: <?= e((string)$dish['serving_desc']) ?> · Đánh giá theo ngưỡng 1 bữa sáng.
                            </p>

                            <!-- Cụm 2 nút hành động bo viên thuốc 40px, đạt min-touch 44x44px -->
                            <div class="row g-2">
                                <?php if ($dishDetailUrl !== ''): ?>
                                    <div class="col-6">
                                        <a
                                            href="<?= e($dishDetailUrl) ?>"
                                            class="btn bsv-btn-paper btn-sm w-100 min-touch d-inline-flex align-items-center justify-content-center"
                                        >
                                            Chi tiết
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <button
                                            type="button"
                                            class="btn btn-warning btn-sm w-100 min-touch d-inline-flex align-items-center justify-content-center gap-1"
                                            @click="if ($store.tray && $store.tray.addItem(<?= $dishId ?>, [], 1).ok) { addedId = <?= $dishId ?>; }"
                                        >
                                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                            <span x-text="addedId === <?= $dishId ?> ? 'Đã thêm ✓' : 'Khay sáng'">Khay sáng</span>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="col-12">
                                        <button
                                            type="button"
                                            class="btn btn-warning btn-sm w-100 min-touch d-inline-flex align-items-center justify-content-center gap-1"
                                            @click="if ($store.tray && $store.tray.addItem(<?= $dishId ?>, [], 1).ok) { addedId = <?= $dishId ?>; }"
                                        >
                                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                            <span x-text="addedId === <?= $dishId ?> ? 'Đã thêm vào Khay sáng ✓' : 'Thêm vào Khay sáng'">Thêm vào Khay sáng</span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
