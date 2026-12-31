<?php
declare(strict_types=1);
/**
 * Trang chủ — Bếp Sáng Việt (DESIGN.md: "Tạp Chí Dinh Dưỡng Sáng Ấm" — Warm Parchment)
 * Hero Video 10s lặp lại + Chuyển cảnh mở Widget Gợi ý nhanh 10 giây (G2)
 *
 * @var array<int, array<string, mixed>> $featuredDishes
 * @var bool $hasMenus
 * @var string $menusUrl
 */
$hasCalculator = isPageEnabled('calculator');
$hasMenus = $hasMenus ?? isPageEnabled('menus');
$hasAnalysis = isPageEnabled('analysis');
$hasAbout = isPageEnabled('about');
$menusUrl = $menusUrl ?? url('/menus');
$heroVideoUrl = asset('assets/video/hero_banner.mp4');
$heroPosterUrl = asset('assets/img/pho_bo.png');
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

<!-- PHÂN KHU 1: HERO VIDEO BANNER BO TRÒN TOÀN MÀN HÌNH (100svh) + CHUYỂN CẢNH MỞ WIDGET 10 GIÂY (G2) -->
<div class="bsv-hero-shell">
<section
    class="bsv-hero-video-section position-relative overflow-hidden d-flex align-items-center"
    x-data="homeQuickFilter(<?= e((string)$homeWidgetCfg) ?>)"
    @keydown.escape.window="closeWidget()"
>
    <!-- Lớp nền Media: Ảnh poster dự phòng (77 KB) + Video 10s lặp lại + Scrim tối ấm -->
    <div class="bsv-hero-video-bg" aria-hidden="true">
        <img
            src="<?= e($heroPosterUrl) ?>"
            alt=""
            class="bsv-hero-poster-bg"
        >
        <video
            x-ref="heroVideo"
            x-show="videoAvailable"
            class="bsv-hero-video"
            autoplay
            muted
            loop
            playsinline
            preload="metadata"
            poster="<?= e($heroPosterUrl) ?>"
            @error="onVideoError()"
        >
            <source src="<?= e($heroVideoUrl) ?>" type="video/mp4" @error="onVideoError()">
        </video>
        <div class="bsv-hero-scrim"></div>
    </div>

    <!-- Nội dung chính Hero: Đẩy cao vùng 1/3 trên, Cột trái luôn hiện, Cột phải trượt mở mượt -->
    <div class="container position-relative z-2 bsv-hero-stage">
        <div class="bsv-hero-grid" :class="{ 'is-widget-open': widgetOpen }">
            <!-- CỘT TRÁI: Giới thiệu & 1 nút CTA duy nhất "Gợi ý bữa ăn sáng" -->
            <div class="bsv-hero-copy">
                <h1 class="bsv-hero-title bsv-hero-title-on-video mb-3">
                    Trợ lý kiểm soát <em>bữa sáng Việt</em> chuẩn xác
                </h1>
                <p class="bsv-hero-lead bsv-hero-lead-on-video mb-4">
                    Tra cứu 6 chỉ số dinh dưỡng sao chiếu từ <strong>Viện Dinh dưỡng Quốc gia</strong>, tùy biến khẩu vị thực tế ngoài quán (<em>ít bánh, không húp hết nước dùng, ít sữa đặc</em>) và tối ưu bữa sáng trong chưa tới 30 giây — 100% miễn phí, không cần đăng nhập.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <button
                        type="button"
                        class="btn btn-warning px-4 min-touch d-inline-flex align-items-center justify-content-center gap-2 bsv-hero-cta"
                        @click="toggleWidget()"
                        :aria-expanded="widgetOpen"
                        aria-controls="homeQuickFilterPanel"
                    >
                        <i class="fa-solid" :class="widgetOpen ? 'fa-chevron-left' : 'fa-wand-magic-sparkles'" aria-hidden="true"></i>
                        <span x-text="widgetOpen ? 'Thu gọn bảng gợi ý' : 'Gợi ý bữa ăn sáng'">Gợi ý bữa ăn sáng</span>
                    </button>
                </div>
            </div>

            <!-- CỘT PHẢI: Bảng Widget Gợi ý nhanh 10 giây (trượt mở mượt, không gắn bệnh nền lên URL query) -->
            <div
                id="homeQuickFilterPanel"
                x-ref="quickFilterPanel"
                class="bsv-hero-widget-wrap"
                :class="{ 'is-open': widgetOpen }"
                :aria-hidden="!widgetOpen"
            >
                <div class="bsv-hero-widget-inner">
                    <div class="bsv-hero-widget-card p-3 p-sm-4">
                        <div class="bsv-widget-stagger bsv-stagger-1 d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h5 bsv-ink fw-semibold mb-0">
                                <i class="fa-solid fa-wand-magic-sparkles bsv-accent-ink me-2" aria-hidden="true"></i>Gợi ý bữa sáng nhanh
                            </h2>
                            <button
                                type="button"
                                class="btn-close min-touch flex-shrink-0"
                                @click="closeWidget()"
                                aria-label="Đóng bảng gợi ý bữa sáng"
                            ></button>
                        </div>

                        <div class="d-grid gap-3">
                            <!-- 1. Mục tiêu sáng -->
                            <div class="bsv-widget-stagger bsv-stagger-2">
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
                            <div class="bsv-widget-stagger bsv-stagger-2">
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
                            <div class="bsv-widget-stagger bsv-stagger-3">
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
                                class="bsv-widget-stagger bsv-stagger-4 btn btn-warning w-100 min-touch d-inline-flex align-items-center justify-content-center gap-2"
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
                                        <div class="bsv-aged-panel d-flex align-items-center justify-content-between gap-2 p-2">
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

                        <!-- 2 liên kết phụ nhỏ ở đáy bảng cho thao tác < 30 giây trên mobile -->
                        <?php if ($hasMenus || $hasCalculator): ?>
                            <div class="mt-3 pt-3 bsv-divider-top d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                                <?php if ($hasMenus): ?>
                                    <a href="<?= e(url('/menus')) ?>" class="bsv-footer-link-accent min-touch d-inline-flex align-items-center gap-1 px-1">
                                        <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                                        <span>Xem đủ 55 món</span>
                                    </a>
                                <?php endif; ?>
                                <?php if ($hasCalculator): ?>
                                    <a href="<?= e(url('/calculator')) ?>" class="bsv-footer-link min-touch d-inline-flex align-items-center gap-1 px-1">
                                        <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                                        <span>Tính ngưỡng cá nhân</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Nút điều khiển Tạm dừng / Phát video chuẩn WCAG 2.2.2 -->
    <button
        type="button"
        class="bsv-hero-video-toggle min-touch"
        x-show="videoAvailable"
        @click="toggleHeroVideo()"
        :aria-pressed="videoPaused"
        :aria-label="videoPaused ? 'Phát video nền' : 'Tạm dừng video nền'"
        :title="videoPaused ? 'Phát video nền' : 'Tạm dừng video nền'"
    >
        <i class="fa-solid" :class="videoPaused ? 'fa-play' : 'fa-pause'" aria-hidden="true"></i>
    </button>
</section>
</div>

<!-- PHÂN KHU 2: THỐNG KÊ SỨC KHỎE NGƯỜI TRƯỞNG THÀNH (NỀN PARCHMENT — TRÍCH NGUỒN CHÍNH THỐNG) -->
<section class="bsv-stats-section py-5" data-reveal-section>
    <div class="container py-lg-2">
        <div class="row justify-content-between align-items-end g-3 mb-4 mb-lg-5">
            <div class="col-lg-7">
                <h2 class="bsv-section-heading mb-2">
                    Vì sao người trưởng thành Việt cần <em>kiểm soát bữa sáng</em>?
                </h2>
                <p class="bsv-body-ink mb-0" style="max-width: 62ch;">
                    Những con số từ điều tra quốc gia và khuyến nghị quốc tế cho thấy lượng muối và đường vượt ngưỡng thường bắt đầu ngay từ tô bún, ổ bánh mì hay ly cà phê sữa đầu ngày.
                </p>
            </div>
            <?php if ($hasCalculator): ?>
                <div class="col-lg-auto">
                    <a href="<?= e(url('/calculator')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center justify-content-center gap-2 px-4">
                        <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                        <span>Tính ngưỡng riêng của bạn</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4 bsv-stat-row">
            <!-- Cột 1: Biểu đồ so sánh Muối (WHO 5,0 g vs Việt Nam 8,1 g) -->
            <div class="col-md-4 bsv-stat-col">
                <div class="bsv-stat-block h-100 d-flex flex-column">
                    <div class="bsv-stat-figure bsv-tabular mb-1">~8,1 g</div>
                    <div class="small fw-semibold bsv-accent-ink mb-3">muối / ngày ở người trưởng thành Việt Nam</div>

                    <div
                        class="bsv-mchart mb-3"
                        role="img"
                        aria-label="Biểu đồ so sánh lượng muối tiêu thụ mỗi ngày: khuyến nghị WHO tối đa 5,0 gam so với thực tế người trưởng thành Việt Nam 8,1 gam, cao gấp khoảng 1,6 lần"
                    >
                        <div class="bsv-mchart-row">
                            <div class="bsv-mchart-head bsv-tabular">
                                <span class="bsv-mchart-label">Khuyến nghị WHO</span>
                                <span class="bsv-mchart-val nutri-text-safe">5,0 g</span>
                            </div>
                            <div class="bsv-mchart-track">
                                <div class="bsv-mchart-fill nutri-bar-safe" style="--bar-w: 50%;"></div>
                                <span class="bsv-mchart-refline" style="--ref-pos: 50%;" aria-hidden="true"></span>
                            </div>
                        </div>

                        <div class="bsv-mchart-row">
                            <div class="bsv-mchart-head bsv-tabular">
                                <span class="bsv-mchart-label">Người lớn VN (STEPS)</span>
                                <span class="bsv-mchart-val nutri-text-danger">8,1 g (~1,6×)</span>
                            </div>
                            <div class="bsv-mchart-track">
                                <div class="bsv-mchart-fill nutri-bar-danger" style="--bar-w: 81%;"></div>
                                <span class="bsv-mchart-refline" style="--ref-pos: 50%;" aria-hidden="true"></span>
                            </div>
                        </div>

                        <div class="bsv-mchart-axis bsv-tabular">
                            <span>0 g</span>
                            <span>Mốc WHO: 5 g</span>
                            <span>10 g</span>
                        </div>
                    </div>

                    <p class="small bsv-body-ink mb-3">
                        Tương đương <strong class="bsv-tabular">~3.240 mg Natri/ngày</strong> — phần lớn đến từ nước dùng món nước và gia vị chấm ngoài quán.
                    </p>
                    <p class="bsv-serving-caption mt-auto mb-0">
                        <i class="fa-solid fa-file-lines me-1" aria-hidden="true"></i>Nguồn: Điều tra quốc gia STEPS — Bộ Y tế &amp; WHO tại Việt Nam (2021).
                    </p>
                </div>
            </div>

            <!-- Cột 2: Biểu đồ thang đo Đường tự do (6 g · 10 g · 1 ly Cà phê sữa đá phin 21,5 g từ DB) -->
            <div class="col-md-4 bsv-stat-col">
                <div class="bsv-stat-block h-100 d-flex flex-column">
                    <div class="bsv-stat-figure bsv-tabular mb-1">&le; 10 g</div>
                    <div class="small fw-semibold bsv-accent-ink mb-3">trần đường tự do tham chiếu cho 1 bữa sáng</div>

                    <div
                        class="bsv-mchart mb-3"
                        role="img"
                        aria-label="Biểu đồ so sánh đường tự do một bữa sáng: trần tiền tiểu đường 6,0 gam, trần mặc định 10,0 gam, so với một ly cà phê sữa đá phin chuẩn 21,5 gam đường tự do"
                    >
                        <div class="bsv-mchart-row">
                            <div class="bsv-mchart-head bsv-tabular">
                                <span class="bsv-mchart-label">Tiền tiểu đường (§4.1)</span>
                                <span class="bsv-mchart-val nutri-text-warn">6,0 g</span>
                            </div>
                            <div class="bsv-mchart-track">
                                <div class="bsv-mchart-fill nutri-bar-warn" style="--bar-w: 24%;"></div>
                                <span class="bsv-mchart-refline" style="--ref-pos: 40%;" aria-hidden="true"></span>
                            </div>
                        </div>

                        <div class="bsv-mchart-row">
                            <div class="bsv-mchart-head bsv-tabular">
                                <span class="bsv-mchart-label">Mặc định 1 bữa (§4.1)</span>
                                <span class="bsv-mchart-val nutri-text-safe">10,0 g</span>
                            </div>
                            <div class="bsv-mchart-track">
                                <div class="bsv-mchart-fill nutri-bar-safe" style="--bar-w: 40%;"></div>
                                <span class="bsv-mchart-refline" style="--ref-pos: 40%;" aria-hidden="true"></span>
                            </div>
                        </div>

                        <div class="bsv-mchart-row">
                            <div class="bsv-mchart-head bsv-tabular">
                                <span class="bsv-mchart-label">1 ly Cà phê sữa đá (DB)</span>
                                <span class="bsv-mchart-val nutri-text-sugar">21,5 g</span>
                            </div>
                            <div class="bsv-mchart-track">
                                <div class="bsv-mchart-fill nutri-bar-sugar" style="--bar-w: 86%;"></div>
                                <span class="bsv-mchart-refline" style="--ref-pos: 40%;" aria-hidden="true"></span>
                            </div>
                        </div>

                        <div class="bsv-mchart-axis bsv-tabular">
                            <span>0 g</span>
                            <span>Trần bữa: 10 g</span>
                            <span>25 g</span>
                        </div>
                    </div>

                    <p class="small bsv-body-ink mb-3">
                        Chỉ <strong class="bsv-tabular">1 ly cà phê sữa đá phin</strong> (<span class="bsv-tabular">40g</span> sữa đặc) đã vượt hơn gấp đôi trần đường tự do của cả bữa sáng.
                    </p>
                    <p class="bsv-serving-caption mt-auto mb-0">
                        <i class="fa-solid fa-file-lines me-1" aria-hidden="true"></i>Nguồn: WHO Sugars Guideline, Bộ quy tắc §4.1 &amp; Kho dữ liệu Bếp Sáng Việt.
                    </p>
                </div>
            </div>

            <!-- Cột 3: Biểu đồ phân đoạn Macro chuẩn 20% Đạm · 55% Tinh bột · 25% Chất béo -->
            <div class="col-md-4 bsv-stat-col">
                <div class="bsv-stat-block h-100 d-flex flex-column">
                    <div class="bsv-stat-figure bsv-tabular mb-1">25–30%</div>
                    <div class="small fw-semibold bsv-accent-ink mb-3">tỷ trọng năng lượng cả ngày dành cho bữa sáng</div>

                    <div
                        class="bsv-mchart mb-3"
                        role="img"
                        aria-label="Biểu đồ phân bổ tỷ lệ đa lượng chuẩn cho một bữa sáng: 20 phần trăm chất đạm, 55 phần trăm tinh bột và 25 phần trăm chất béo"
                    >
                        <div class="bsv-mchart-head">
                            <span class="bsv-mchart-label">Phân bổ đa lượng chuẩn (§4.1)</span>
                            <span class="bsv-mchart-val bsv-tabular">100%</span>
                        </div>
                        <div class="bsv-mchart-segbar">
                            <div class="bsv-mchart-seg nutri-bar-protein" style="--seg-w: 20%;" title="Chất đạm 20%"></div>
                            <div class="bsv-mchart-seg nutri-bar-carb" style="--seg-w: 55%;" title="Tinh bột 55%"></div>
                            <div class="bsv-mchart-seg nutri-bar-fat" style="--seg-w: 25%;" title="Chất béo 25%"></div>
                        </div>

                        <div class="bsv-mchart-legend bsv-tabular">
                            <div class="bsv-mchart-legend-item">
                                <span class="bsv-mchart-legend-top">
                                    <span class="bsv-mchart-dot nutri-bar-protein" aria-hidden="true"></span>Đạm
                                </span>
                                <strong class="nutri-text-protein">20%</strong>
                            </div>
                            <div class="bsv-mchart-legend-item">
                                <span class="bsv-mchart-legend-top">
                                    <span class="bsv-mchart-dot nutri-bar-carb" aria-hidden="true"></span>Tinh bột
                                </span>
                                <strong class="nutri-text-carb">55%</strong>
                            </div>
                            <div class="bsv-mchart-legend-item">
                                <span class="bsv-mchart-legend-top">
                                    <span class="bsv-mchart-dot nutri-bar-fat" aria-hidden="true"></span>Chất béo
                                </span>
                                <strong class="nutri-text-fat">25%</strong>
                            </div>
                        </div>

                        <div class="bsv-mchart-axis bsv-tabular">
                            <span>Giảm cân: 25%</span>
                            <span>Giữ dáng: 27%</span>
                            <span>Tăng cơ: 30%</span>
                        </div>
                    </div>

                    <p class="small bsv-body-ink mb-3">
                        Cân đối 3 nhóm đa lượng giúp đường huyết ổn định, no lâu và tránh ăn bù quá mức vào buổi trưa.
                    </p>
                    <p class="bsv-serving-caption mt-auto mb-0">
                        <i class="fa-solid fa-file-lines me-1" aria-hidden="true"></i>Nguồn: Viện Dinh dưỡng Quốc gia &amp; Công thức chuẩn §4.1.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PHÂN KHU 3: SƠ ĐỒ 2 CỔNG ĐỘC LẬP & MÔ PHỎNG GẠT THỬ AN TOÀN DỊ ỨNG — NỀN AGED PAPER -->
<section class="bsv-aged-section py-5" data-reveal-section>
    <div class="container py-lg-2">
        <div class="row g-4 g-lg-5 align-items-center">
            <!-- Cột trái: Sơ đồ quy trình 3 bước dọc cực gọn -->
            <div class="col-lg-5">
                <h2 class="bsv-section-heading mb-2">
                    An toàn dị ứng luôn đi trước <em>Điểm cân bằng</em>
                </h2>
                <p class="bsv-body-ink small mb-4">
                    Hệ thống tách rạch ròi 2 cổng độc lập để bạn không bao giờ chọn nhầm món xung đột dù điểm dinh dưỡng rất cao.
                </p>

                <ol class="bsv-flow-steps mb-4">
                    <li class="bsv-flow-step">
                        <span class="bsv-flow-node is-danger" aria-hidden="true">
                            <i class="fa-solid fa-shield-halved"></i>
                        </span>
                        <div>
                            <div class="small fw-semibold bsv-ink">Cổng 1 · Quét Dị ứng &amp; Dạ dày</div>
                            <p class="bsv-serving-caption mb-0">
                                Phát hiện xung đột → đẩy <strong>Banner Đỏ</strong> lên vị trí số 1 và tắt mọi lời khen.
                            </p>
                        </div>
                    </li>

                    <li class="bsv-flow-step">
                        <span class="bsv-flow-node" aria-hidden="true">
                            <i class="fa-solid fa-gauge-high"></i>
                        </span>
                        <div>
                            <div class="small fw-semibold bsv-ink">Cổng 2 · Chấm Điểm 6 chỉ số (0–100)</div>
                            <p class="bsv-serving-caption mb-0">
                                Đánh giá độc lập Calo, Đạm, Carb, Béo, Đường tự do và Natri sau tùy biến.
                            </p>
                        </div>
                    </li>

                    <li class="bsv-flow-step">
                        <span class="bsv-flow-node is-accent" aria-hidden="true">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </span>
                        <div>
                            <div class="small fw-semibold bsv-ink">Smart Swap 1 chạm + Hoàn tác</div>
                            <p class="bsv-serving-caption mb-0">
                                Gợi ý đổi món hoặc tùy biến ngoài quán mà không phát sinh dị ứng mới.
                            </p>
                        </div>
                    </li>
                </ol>

                <?php if ($hasAnalysis): ?>
                    <a href="<?= e(url('/analysis')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center gap-2 px-4">
                        <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                        <span>Mở trang Phân tích Khay sáng</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Cột phải: Thẻ mô phỏng tương tác gạt thử 1 chạm (Alpine.js thuần, 0 KB thư viện mới) -->
            <div class="col-lg-7" x-data="{ peanutAllergy: true }">
                <div class="bsv-parchment-card p-3 p-sm-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <div class="small fw-semibold bsv-ink">Thử gạt hồ sơ trên ví dụ: Mì Quảng tôm thịt</div>
                            <div class="bsv-serving-caption">Minh họa cơ chế 2 cổng độc lập khi điểm cân bằng đạt 92/100</div>
                        </div>
                    </div>

                    <!-- Cụm 2 nút gạt thử trạng thái dị ứng (min-touch 44x44px) -->
                    <div class="bsv-sim-toggle mb-3" role="group" aria-label="Chọn trạng thái hồ sơ dị ứng để xem minh họa">
                        <button
                            type="button"
                            class="bsv-sim-toggle-btn min-touch"
                            :class="!peanutAllergy ? 'is-active-safe' : ''"
                            :aria-pressed="!peanutAllergy"
                            @click="peanutAllergy = false"
                        >
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            <span>Đã khai: Không dị ứng</span>
                        </button>
                        <button
                            type="button"
                            class="bsv-sim-toggle-btn min-touch"
                            :class="peanutAllergy ? 'is-active-danger' : ''"
                            :aria-pressed="peanutAllergy"
                            @click="peanutAllergy = true"
                        >
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <span>Dị ứng Đậu phộng</span>
                        </button>
                    </div>

                    <!-- CỔNG 1 (Vị trí số 1 — luôn nằm trên cùng): Trượt đổi mượt giữa Banner Đỏ & Dải Xanh -->
                    <div class="bsv-sim-collapse" :class="{ 'is-open': peanutAllergy }">
                        <div class="bsv-sim-collapse-inner">
                            <div class="bsv-safety-banner-red p-3" role="note">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span class="badge badge-nutri-danger small">
                                        <i class="fa-solid fa-ban" aria-hidden="true"></i>Cổng 1 · Cảnh báo Đỏ (Ưu tiên số 1)
                                    </span>
                                </div>
                                <p class="small fw-semibold mb-1">
                                    Phát hiện Đậu phộng trong Mì Quảng tôm thịt
                                </p>
                                <p class="bsv-serving-caption mb-0">
                                    <i class="fa-solid fa-store-slash me-1" aria-hidden="true"></i>Quán ăn có thể dùng chung dụng cụ chế biến — hãy hỏi trực tiếp người bán trước khi ăn.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bsv-sim-collapse" :class="{ 'is-open': !peanutAllergy }">
                        <div class="bsv-sim-collapse-inner">
                            <div class="bsv-sim-safe-strip p-3" role="note">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge badge-nutri-safe small">
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>Cổng 1 đạt · An toàn theo dữ liệu hiện có
                                    </span>
                                </div>
                                <p class="bsv-serving-caption mb-0">
                                    Không phát hiện chất xung đột với hồ sơ dị ứng đã xác nhận của bạn.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Đường nối trực quan Cổng 1 -> Cổng 2 -->
                    <div class="bsv-sim-connector" :class="peanutAllergy ? 'is-danger' : 'is-safe'">
                        <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                        <span>Cổng 2 chấm điểm độc lập</span>
                    </div>

                    <!-- CỔNG 2: Vòng Điểm Cân Bằng giữ nguyên 92/100 nhưng tự bật/tắt lời khen -->
                    <div class="bsv-aged-panel p-3 d-flex align-items-center gap-3">
                        <div
                            class="bsv-score-ring-sm bsv-tabular bsv-mono"
                            :class="peanutAllergy ? 'is-danger' : 'is-safe'"
                            aria-hidden="true"
                        >
                            <span class="fw-bold bsv-ink lh-1">92</span>
                            <span class="bsv-metric-label">/ 100</span>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="small fw-semibold bsv-ink">Điểm cân bằng 6 chỉ số</span>
                                <span
                                    class="badge small"
                                    :class="peanutAllergy ? 'badge-nutri-danger' : 'badge-nutri-safe'"
                                >
                                    <i class="fa-solid" :class="peanutAllergy ? 'fa-volume-xmark' : 'fa-thumbs-up'" aria-hidden="true"></i>
                                    <span x-text="peanutAllergy ? 'Đã tắt lời khen' : 'Cân bằng tốt'">Đã tắt lời khen</span>
                                </span>
                            </div>
                            <p
                                class="bsv-serving-caption mb-0"
                                x-text="peanutAllergy
                                    ? 'Điểm dinh dưỡng vẫn giữ 92/100 nhưng hệ thống khóa sạch lời khen để không gây chủ quan về dị ứng.'
                                    : 'Khi Cổng 1 không có xung đột dị ứng/dạ dày, hệ thống mới hiển thị lời khen tích cực cho bữa sáng.'"
                            >
                                Điểm dinh dưỡng vẫn giữ 92/100 nhưng hệ thống khóa sạch lời khen để không gây chủ quan về dị ứng.
                            </p>
                        </div>
                    </div>

                    <!-- BƯỚC 3: Dải Smart Swap trượt hiện khi phát hiện dị ứng -->
                    <div class="bsv-sim-collapse" :class="{ 'is-open': peanutAllergy }">
                        <div class="bsv-sim-collapse-inner pt-3">
                            <div class="bsv-sim-swap-box p-2 px-3 d-flex align-items-center gap-2 small">
                                <i class="fa-solid fa-wand-magic-sparkles bsv-accent-ink flex-shrink-0" aria-hidden="true"></i>
                                <span class="bsv-body-ink">
                                    <strong>Gợi ý Smart Swap:</strong> Đổi sang <strong class="bsv-ink">Phở gà ta</strong> (không chứa đậu phộng) chỉ bằng 1 chạm.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- PHÂN KHU 4: LƯỚI 6 MÓN SÁNG TIÊU BIỂU (SSR SEO — NỀN PARCHMENT) -->
<section class="py-5" data-reveal-section x-data="{ addedId: null }">
    <div class="container py-lg-2">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <h2 class="bsv-section-heading mb-1">Món sáng Việt <em>tiêu biểu</em> trong kho dữ liệu</h2>
                <p class="bsv-muted-ink small mb-0">
                    Số liệu ước tính cho 1 khẩu phần chuẩn<?php if ($hasCalculator): ?> — <a href="<?= e(url('/calculator')) ?>" class="bsv-footer-link-accent">Lập hồ sơ dị ứng &amp; ngưỡng riêng tại Tính ngưỡng</a><?php endif; ?>.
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

                    // Nhãn tín hiệu tinh tế cho lưới trưng bày Trang chủ (PROJECT_SPEC §2 #7 & DESIGN.md):
                    // Giảm Alert Fatigue, ngôn ngữ đời thực và tuyệt đối không dùng chấm Xanh khi chưa khai dị ứng
                    if ($sodiumVal > 900) {
                        $signalDotClass = 'is-danger';
                        $signalLabel = $typeCode === 'soup' ? 'Lưu ý muối nước dùng' : 'Lưu ý lượng Natri';
                    } elseif ($sugarVal > 15.0) {
                        $signalDotClass = 'is-sugar';
                        $signalLabel = 'Nhiều đường tự do';
                    } elseif ($kcalVal > 750.0) {
                        $signalDotClass = 'is-danger';
                        $signalLabel = 'Khẩu phần giàu năng lượng';
                    } elseif ($sodiumVal > 600 || $sugarVal > 10.0 || $kcalVal > 500.0) {
                        $signalDotClass = 'is-warn';
                        $signalLabel = 'Cần cân đối khẩu phần';
                    } else {
                        $signalDotClass = 'is-warn';
                        $signalLabel = 'Chưa lọc dị ứng';
                    }
                ?>
                <div class="col-md-6 col-lg-4 reveal-from-up <?= e($delayClass) ?>">
                    <article class="bsv-dish-card h-100 d-flex flex-column">
                        <div class="dish-card-media" data-dish-type="<?= e($typeCode) ?>">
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
                            <!-- Hàng meta: Loại + Miền | Nhãn tín hiệu tinh tế (chấm màu ngữ nghĩa + chữ tự nhiên) -->
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small bsv-muted-ink">
                                    <?= e($typeText) ?> <span class="bsv-accent-ink" aria-hidden="true">·</span> <?= e($regionText) ?>
                                </span>
                                <span class="bsv-signal-pill">
                                    <span class="bsv-signal-dot <?= e($signalDotClass) ?>" aria-hidden="true"></span>
                                    <span><?= e($signalLabel) ?></span>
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

<!-- PHÂN KHU 5: NỀN TẢNG PHƯƠNG PHÁP MINH BẠCH — EDITORIAL SPEC LEDGER GỌN (NỀN AGED PAPER) -->
<section class="bsv-aged-section bsv-guidance-section py-5" data-reveal-section>
    <div class="container py-lg-2">
        <div class="row g-4 g-lg-5 align-items-lg-center">
            <div class="col-lg-4">
                <h2 class="bsv-section-heading mb-2">
                    Nền tảng <em>phương pháp</em> minh bạch
                </h2>
                <p class="bsv-body-ink small mb-3">
                    Mọi con số và ngưỡng tính toán đều có tài liệu đối chiếu công khai, không ước lượng cảm tính.
                </p>
                <?php if ($hasAbout): ?>
                    <a href="<?= e(url('/about')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center justify-content-center gap-2 px-4">
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                        <span>Xem minh bạch nguồn</span>
                    </a>
                <?php endif; ?>
            </div>

            <div class="col-lg-8">
                <div class="bsv-ledger-list">
                    <div class="bsv-ledger-row">
                        <div class="bsv-ledger-anchor bsv-tabular">55 món</div>
                        <div>
                            <h3 class="bsv-ledger-title mb-1">Chuẩn hóa từng gram nguyên liệu</h3>
                            <p class="small bsv-body-ink mb-0">
                                Tách riêng bánh, nước dùng, sữa đặc từ <strong>Viện Dinh dưỡng &amp; USDA</strong>, công khai tại <span class="bsv-mono">dish_recipes_ref.csv</span>.
                            </p>
                        </div>
                    </div>

                    <div class="bsv-ledger-row">
                        <div class="bsv-ledger-anchor bsv-tabular">&ge; BMR</div>
                        <div>
                            <h3 class="bsv-ledger-title mb-1">Ngưỡng thể trạng có sàn an toàn</h3>
                            <p class="small bsv-body-ink mb-0">
                                Tính bằng <strong>Mifflin-St Jeor</strong>, không hạ calo dưới BMR và tự khóa Giảm cân khi <span class="bsv-tabular">BMI &lt; 18,5</span>.
                            </p>
                        </div>
                    </div>

                    <div class="bsv-ledger-row">
                        <div class="bsv-ledger-anchor bsv-tabular">100%</div>
                        <div>
                            <h3 class="bsv-ledger-title mb-1">Riêng tư cục bộ cho Khách</h3>
                            <p class="small bsv-body-ink mb-0">
                                Mọi lọc dị ứng và phân tích chạy ngay trên trình duyệt, không gửi dữ liệu sức khỏe lên máy chủ.
                            </p>
                        </div>
                    </div>
                </div>

                <p class="bsv-serving-caption mt-3 mb-0">
                    <i class="fa-solid fa-circle-info bsv-accent-ink me-1" aria-hidden="true"></i>
                    Các tài liệu trên là nguồn tham khảo công khai cho bộ quy tắc §4.1; các tổ chức y tế không trực tiếp thẩm định hay bảo trợ dự án.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- PHÂN KHU 6: ĐIỂM CHỐT HÀNH ĐỘNG (CLOSING CTA — NỀN PARCHMENT NỐI LIỀN MẠCH VÀO FOOTER AGED PAPER) -->
<section class="bsv-closing-cta-section py-5" data-reveal-section>
    <div class="container py-lg-3">
        <div class="bsv-closing-cta-inner mx-auto text-center">
            <h2 class="bsv-section-heading mb-3">
                Sẵn sàng kiểm soát <em>bữa sáng mai</em> của bạn?
            </h2>
            <p class="bsv-body-ink mb-4">
                Lập ngưỡng 6 chỉ số cá nhân trong 30 giây hoặc mở ngay từ điển 55 món sáng 3 miền — hoàn toàn miễn phí và không cần tạo tài khoản.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <?php if ($hasCalculator): ?>
                    <a href="<?= e(url('/calculator')) ?>" class="btn btn-warning px-4 min-touch d-inline-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                        <span>Tính ngưỡng cá nhân</span>
                    </a>
                <?php endif; ?>
                <?php if ($hasMenus): ?>
                    <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-warning px-4 min-touch d-inline-flex align-items-center justify-content-center gap-2">
                        <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                        <span>Khám phá 55 món sáng</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
