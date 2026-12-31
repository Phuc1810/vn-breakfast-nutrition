<?php
declare(strict_types=1);

$analysisInitConfig = [
    'allergens'        => $allergens ?? [],
    'conditions'       => $conditions ?? [],
    'qualitativeRisks' => $qualitativeRisks ?? [],
];
$menusHref = (string)($menusUrl ?? url('/menus'));
$calcHref = (string)($calculatorUrl ?? url('/calculator'));
?>
<section
    class="py-4 py-lg-5"
    x-data="analysisPage(<?= e((string)json_encode($analysisInitConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>)"
>
    <div class="container">
        <!-- TẦNG ĐẦU: EDITORIAL HEADER & THANH NGỮ CẢNH HỒ SƠ -->
        <header class="mb-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-3">
                <div>
                    <h1 class="bsv-analysis-title mb-2">Phân tích khay bữa sáng</h1>
                    <p class="small bsv-muted-ink mb-0">
                        Đánh giá cân bằng dinh dưỡng, ưu tiên cảnh báo dị ứng lên trên cùng và gợi ý đổi món nhẹ nhàng chỉ với 1 chạm.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                    <a href="<?= e($menusHref) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center gap-2 px-3">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Thêm / đổi món</span>
                    </a>
                    <a href="<?= e($calcHref) ?>" class="btn btn-outline-secondary btn-sm min-touch d-inline-flex align-items-center gap-2 px-3">
                        <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        <span x-text="profileSummary.isPersonalized ? 'Chỉnh hồ sơ mục tiêu' : 'Cá nhân hóa mục tiêu'">Cá nhân hóa mục tiêu</span>
                    </a>
                </div>
            </div>

            <!-- Thanh ngữ cảnh hồ sơ đang áp dụng (1 dòng Warm Parchment) -->
            <div class="bsv-analysis-context-bar px-3 py-2" id="analysisProfileContextBar">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 small">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span
                            class="bsv-dish-type-pill"
                            x-text="profileSummary.hasCustomTargets ? 'Mục tiêu cá nhân của bạn' : 'Mục tiêu chuẩn 1 bữa sáng'"
                        >Mục tiêu chuẩn 1 bữa sáng</span>
                        <span class="bsv-body-ink bsv-tabular">
                            <strong class="bsv-ink" x-text="profileSummary.targets.target_kcal">500</strong> kcal ·
                            Đạm <strong class="nutri-text-protein" x-text="profileSummary.targets.target_protein_g">25</strong>g ·
                            Đường tối đa <strong class="nutri-text-sugar" x-text="profileSummary.targets.max_free_sugar_g">10</strong>g ·
                            Natri tối đa <strong class="nutri-text-sodium" x-text="profileSummary.targets.max_sodium_mg">600</strong>mg
                        </span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <template x-if="profileSummary.allergyCount > 0">
                            <span class="badge badge-nutri-danger">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                <span x-text="profileSummary.allergyCount + ' dị ứng đang lọc'"></span>
                            </span>
                        </template>
                        <template x-if="profileSummary.allergyCount === 0 && profileSummary.allergenDeclared">
                            <span class="badge badge-nutri-safe">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                Đã khai không dị ứng
                            </span>
                        </template>
                        <template x-if="profileSummary.allergyCount === 0 && !profileSummary.allergenDeclared">
                            <span class="badge badge-nutri-warn">
                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                Chưa khai dị ứng
                            </span>
                        </template>
                        <template x-if="profileSummary.conditionCount > 0">
                            <span class="badge badge-nutri-warn">
                                <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
                                <span x-text="profileSummary.conditionCount + ' lưu ý sức khỏe'"></span>
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </header>

        <!-- EMPTY STATE khi Khay bữa sáng đang trống -->
        <div
            id="analysisEmptyState"
            class="bsv-empty-state text-center py-5 px-3 px-sm-4"
            x-show="isEmpty"
        >
            <div class="bsv-analysis-empty">
                <div class="bsv-analysis-empty-icon mb-3">
                    <i class="fa-solid fa-bowl-rice" aria-hidden="true"></i>
                </div>
                <h2 class="bsv-section-heading mb-2">Khay bữa sáng của bạn đang trống</h2>
                <p class="small bsv-muted-ink mb-4">
                    Hãy chọn ít nhất 1 món từ Từ điển món sáng để xem biểu đồ dinh dưỡng, kiểm tra dị ứng và nhận gợi ý tối ưu 1 chạm.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="<?= e($menusHref) ?>" class="btn btn-warning fw-semibold min-touch d-inline-flex align-items-center gap-2 px-4">
                        <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                        <span>Chọn món bữa sáng ngay</span>
                    </a>
                    <a href="<?= e($calcHref) ?>" class="btn btn-outline-secondary min-touch d-inline-flex align-items-center gap-2 px-4">
                        <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                        <span>Tính mục tiêu cá nhân</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- NỘI DUNG PHÂN TÍCH KHI KHAY CÓ MÓN -->
        <div x-show="!isEmpty" style="display: none;">

            <!-- ===============================================================
                 1. BANNER AN TOÀN ĐỎ — ƯU TIÊN CAO NHẤT TRÊN CÙNG (1 LỚP RÕ NÉT)
                 =============================================================== -->
            <div
                id="analysisRedSafetyBanner"
                class="bsv-safety-banner-red p-3 p-sm-4 mb-4"
                role="alert"
                x-show="showRedBanner"
            >
                <div class="d-flex align-items-start gap-3">
                    <div class="fs-4 flex-shrink-0 pt-1">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge badge-nutri-danger">
                                <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                Cảnh báo an toàn
                            </span>
                            <h2 class="h6 fw-bold mb-0">
                                Cần đặc biệt lưu ý trước khi dùng bữa sáng này
                            </h2>
                        </div>

                        <template x-if="conflictingAllergenLabels.length > 0">
                            <p class="small fw-semibold mb-2">
                                <i class="fa-solid fa-shield-virus me-1" aria-hidden="true"></i>
                                Khay có thành phần trùng chất dị ứng / không dung nạp đã khai:
                                <span x-text="conflictingAllergenLabels.join(', ')"></span>.
                            </p>
                        </template>

                        <ul class="small ps-3 mb-2">
                            <template x-for="(reason, rIdx) in redReasons" :key="'red-' + rIdx">
                                <li class="mb-1" x-text="reason.message"></li>
                            </template>
                        </ul>

                        <p class="bsv-serving-caption pt-2 mt-2 border-top mb-0">
                            <strong>Lưu ý lây nhiễm chéo:</strong>
                            <span x-text="crossContactNotice"></span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Banner Cảnh báo Vàng (khi không có Đỏ) -->
            <div
                id="analysisYellowSafetyBanner"
                class="bsv-safety-banner-warn p-3 p-sm-4 mb-4"
                role="status"
                x-show="showYellowBanner"
            >
                <div class="d-flex align-items-start gap-3">
                    <div class="fs-5 flex-shrink-0 pt-1">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small mb-1">Một vài yếu tố cần cân nhắc thêm</div>
                        <ul class="small ps-3 mb-0">
                            <template x-for="(reason, yIdx) in yellowReasons" :key="'yellow-' + yIdx">
                                <li class="mb-1" x-text="reason.message"></li>
                            </template>
                        </ul>
                        <template x-if="!profileSummary.allergenDeclared">
                            <div class="mt-2">
                                <a href="<?= e($calcHref . '#allergenSection') ?>" class="bsv-footer-link-accent small fw-semibold">
                                    Cập nhật thông tin dị ứng →
                                </a>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Banner An toàn Xanh -->
            <div
                id="analysisGreenSafetyBanner"
                class="bsv-safety-banner-safe p-3 mb-4"
                role="status"
                x-show="showGreenBanner"
            >
                <div class="d-flex align-items-center gap-3 small">
                    <i class="fa-solid fa-circle-check fs-5 flex-shrink-0" aria-hidden="true"></i>
                    <div>
                        <strong>Phù hợp với bữa sáng của bạn</strong> — Các chỉ số dinh dưỡng và thành phần đã kiểm tra đều nằm trong mức khuyến nghị.
                    </div>
                </div>
            </div>

            <!-- Thanh Hoàn tác 1 chạm -->
            <template x-if="hasUndo">
                <div
                    id="analysisUndoBar"
                    class="bsv-analysis-undo-bar px-3 px-sm-4 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-4"
                    role="status"
                >
                    <div class="small">
                        <i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>
                        <strong>Đã áp dụng thay đổi:</strong>
                        <span x-text="undoReason"></span>
                    </div>
                    <button
                        type="button"
                        class="btn bsv-analysis-undo-btn btn-sm min-touch px-3 flex-shrink-0"
                        @click="undoSwap()"
                    >
                        <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>
                        Hoàn tác 1 chạm
                    </button>
                </div>
            </template>

            <!-- ===============================================================
                 TẦNG 1: TỔNG QUAN BỮA SÁNG (12 CỘT · 5 : 7 · ALIGN-ITEMS-STRETCH)
                 =============================================================== -->
            <div class="row g-4 align-items-stretch mb-4">
                <!-- Trái (5 cột): Điểm Cân Bằng Bữa Sáng -->
                <div class="col-lg-5 d-flex flex-column">
                    <div class="bsv-surface-card h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-3" id="analysisScoreCard">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 class="h6 fw-semibold bsv-ink mb-0">Điểm cân bằng bữa sáng</h2>
                            <span
                                class="badge"
                                :class="scoreHeadline.badgeClass"
                                x-text="scoreHeadline.shortStatus"
                            ></span>
                        </div>

                        <div class="d-flex align-items-center gap-4 my-1">
                            <div class="bsv-score-ring-box">
                                <svg viewBox="0 0 120 120" class="bsv-score-ring-svg" aria-hidden="true">
                                    <circle cx="60" cy="60" r="50" fill="#fef9ef" stroke="#d1c9bf" stroke-width="9"></circle>
                                    <circle
                                        cx="60"
                                        cy="60"
                                        r="50"
                                        fill="none"
                                        stroke-width="9"
                                        stroke-linecap="round"
                                        class="bsv-score-ring-arc"
                                        :stroke="scoreHeadline.ringColor"
                                        :stroke-dasharray="scoreRingDashArray"
                                    ></circle>
                                </svg>
                                <div class="bsv-score-ring-center bsv-tabular">
                                    <span class="bsv-score-ring-num" x-text="analysis ? analysis.balance_score : 0">0</span>
                                    <span class="bsv-serving-caption">/ 100</span>
                                </div>
                            </div>

                            <div class="min-w-0">
                                <div class="small fw-semibold bsv-ink mb-1" x-text="scoreHeadline.label"></div>
                                <p class="bsv-serving-caption mb-0" x-text="scoreHeadline.subtext"></p>
                            </div>
                        </div>

                        <template x-if="analysis && analysis.low_energy_warning">
                            <div class="bsv-caffeine-note small mb-0">
                                <i class="fa-solid fa-bolt me-1" aria-hidden="true"></i>
                                Bữa sáng đang khá ít năng lượng (dưới 35% mục tiêu) — bạn có thể thêm 1 món nhẹ để đủ sức buổi sáng.
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Phải (7 cột): Biểu đồ Donut Chart.js + 3 Ô Dưỡng Chất Chính -->
                <div class="col-lg-7 d-flex flex-column">
                    <div class="bsv-surface-card h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-3" id="analysisMacroCard">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 class="h6 fw-semibold bsv-ink mb-0">Cân đối dưỡng chất chính</h2>
                            <span class="bsv-serving-caption">Gợi ý cân đối: 20% Đạm · 55% Tinh bột · 25% Chất béo</span>
                        </div>

                        <div class="d-flex flex-column flex-sm-row align-items-center gap-4">
                            <div class="bsv-donut-stage">
                                <canvas x-ref="macroChartCanvas" aria-label="Biểu đồ tỷ lệ Đạm, Tinh bột, Chất béo"></canvas>
                                <div class="bsv-donut-center bsv-tabular">
                                    <strong class="bsv-ink fs-5 lh-1" x-text="macroTotals.kcal">0</strong>
                                    <span class="bsv-serving-caption">kcal</span>
                                </div>
                            </div>

                            <div class="flex-grow-1 w-100">
                                <div class="row g-2">
                                    <div class="col-4">
                                        <div class="bsv-parchment-panel p-3 h-100">
                                            <div class="d-flex align-items-center gap-1 bsv-serving-caption mb-1">
                                                <span class="bsv-macro-swatch is-protein" aria-hidden="true"></span>
                                                <span>Đạm</span>
                                            </div>
                                            <div class="fs-5 fw-bold nutri-text-protein bsv-tabular lh-sm" x-text="macroSummary.protein + '%'">0%</div>
                                            <div class="bsv-serving-caption bsv-tabular" x-text="macroTotals.protein_g + 'g'">0g</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bsv-parchment-panel p-3 h-100">
                                            <div class="d-flex align-items-center gap-1 bsv-serving-caption mb-1">
                                                <span class="bsv-macro-swatch is-carb" aria-hidden="true"></span>
                                                <span>Tinh bột</span>
                                            </div>
                                            <div class="fs-5 fw-bold nutri-text-carb bsv-tabular lh-sm" x-text="macroSummary.carb + '%'">0%</div>
                                            <div class="bsv-serving-caption bsv-tabular" x-text="macroTotals.carb_g + 'g'">0g</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bsv-parchment-panel p-3 h-100">
                                            <div class="d-flex align-items-center gap-1 bsv-serving-caption mb-1">
                                                <span class="bsv-macro-swatch is-fat" aria-hidden="true"></span>
                                                <span>Chất béo</span>
                                            </div>
                                            <div class="fs-5 fw-bold nutri-text-fat bsv-tabular lh-sm" x-text="macroSummary.fat + '%'">0%</div>
                                            <div class="bsv-serving-caption bsv-tabular" x-text="macroTotals.fat_g + 'g'">0g</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- HỘP MẸO GIẢM MUỐI MÓN NƯỚC VIỆT (Warm Parchment + Terracotta, 1 chạm) -->
            <template x-if="brothReductionEstimate">
                <div
                    id="analysisBrothTipCard"
                    class="bsv-broth-tip-card p-3 p-sm-4 mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3"
                >
                    <div>
                        <div class="small fw-semibold bsv-accent-ink mb-1">
                            <i class="fa-solid fa-spoon me-1" aria-hidden="true"></i>
                            Mẹo giảm mặn cho món nước Việt (không húp hết nước dùng)
                        </div>
                        <p class="small bsv-body-ink mb-0 bsv-tabular">
                            Nếu để lại khoảng nửa bát nước dùng, tổng Natri cả khay ước tính giảm
                            <strong class="bsv-gi-text-low" x-text="'−' + brothReductionEstimate.savedSodium + ' mg'"></strong>,
                            từ <span x-text="brothReductionEstimate.currentTotalSodium + ' mg'"></span>
                            xuống còn <strong class="bsv-ink" x-text="brothReductionEstimate.estimatedTotalSodium + ' mg'"></strong>
                            <span class="bsv-muted-ink" x-text="'(mức gợi ý ' + brothReductionEstimate.maxSodium + ' mg)'"></span>.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-warning btn-sm fw-semibold min-touch px-4 flex-shrink-0"
                        @click="applyBrothReduction()"
                    >
                        <i class="fa-solid fa-wand-magic-sparkles me-1" aria-hidden="true"></i>
                        Bật không húp hết nước dùng
                    </button>
                </div>
            </template>

            <!-- ===============================================================
                 TẦNG 2: CHI TIẾT & TỐI ƯU (7 : 5 · CỘT PHẢI STICKY)
                 =============================================================== -->
            <div class="row g-4 align-items-start">
                <!-- CỘT TRÁI (7 CỘT): 6 THANH DƯỠNG CHẤT + DANH SÁCH MÓN TRONG KHAY -->
                <div class="col-lg-7 d-flex flex-column gap-4">

                    <!-- Chi tiết 6 dưỡng chất với vạch mốc 100% -->
                    <div class="bsv-surface-card p-3 p-sm-4" id="analysisProgressBarsCard">
                        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                            <h2 class="h6 fw-semibold bsv-ink mb-0">Chi tiết các dưỡng chất</h2>
                            <span class="bsv-serving-caption">Vạch dọc là mốc 100% mục tiêu bữa sáng</span>
                        </div>

                        <div class="bsv-detail-chart-panel p-3 p-sm-4 d-grid gap-3">
                            <template x-for="bar in progressBars" :key="bar.key">
                                <div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-baseline small mb-1 gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-semibold bsv-ink" x-text="bar.label"></span>
                                            <span
                                                class="badge"
                                                :class="{
                                                    'badge-nutri-safe': bar.status === 'safe',
                                                    'badge-nutri-warn': bar.status === 'warn',
                                                    'badge-nutri-danger': bar.status === 'danger'
                                                }"
                                                x-text="bar.statusText"
                                            ></span>
                                        </div>
                                        <div class="bsv-tabular text-end">
                                            <strong :class="bar.textClass" x-text="bar.actual + ' ' + bar.unit"></strong>
                                            <span class="bsv-muted-ink" x-text="' / ' + bar.target + ' ' + bar.unit + ' (' + bar.pct + '%)'"></span>
                                        </div>
                                    </div>
                                    <div class="bsv-thresh-track" role="progressbar" :aria-valuenow="bar.pct" aria-valuemin="0" aria-valuemax="160">
                                        <div
                                            class="bsv-thresh-fill"
                                            :class="bar.barClass"
                                            :style="'width: ' + bar.barWidth + '%'"
                                        ></div>
                                        <div
                                            class="bsv-thresh-marker"
                                            title="Mốc 100% mục tiêu bữa sáng"
                                            :style="'left: ' + bar.thresholdMarkerPct + '%'"
                                        ></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Danh sách món trong Khay (quản lý tại chỗ) -->
                    <div class="bsv-surface-card p-3 p-sm-4" id="analysisTrayListCard">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h6 fw-semibold bsv-ink mb-0">
                                Món trong khay (<span class="bsv-tabular" x-text="tray ? tray.totalUnits : 0">0</span> phần)
                            </h2>
                            <button
                                type="button"
                                class="btn btn-link btn-sm bsv-footer-link text-decoration-none p-0"
                                @click="clearTray()"
                            >
                                <i class="fa-solid fa-broom me-1" aria-hidden="true"></i>Xóa hết khay
                            </button>
                        </div>

                        <div class="d-grid gap-2">
                            <template x-for="item in enrichedItems" :key="'line-' + item.index + '-' + item.dish_id">
                                <div class="bsv-tray-line p-2 p-sm-3 d-flex flex-wrap flex-sm-nowrap align-items-center gap-3">
                                    <div
                                        class="bsv-tray-thumb"
                                        :class="isStudioThumb(item) ? 'is-studio' : 'is-cover'"
                                    >
                                        <img
                                            :src="item.image_src"
                                            :alt="item.name_vi"
                                            loading="lazy"
                                            data-fallback-dish
                                        >
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-semibold bsv-ink text-truncate" x-text="item.name_vi"></div>
                                        <template x-if="item.isArchived">
                                            <span class="badge badge-nutri-warn mt-1">Món không còn khả dụng</span>
                                        </template>
                                        <template x-if="!item.isArchived && item.modifier_labels.length > 0">
                                            <div class="d-flex flex-wrap gap-1 my-1">
                                                <template x-for="(lbl, mIdx) in item.modifier_labels" :key="'ml-' + mIdx">
                                                    <span class="bsv-healthy-tip-pill" x-text="lbl"></span>
                                                </template>
                                            </div>
                                        </template>
                                        <div class="bsv-serving-caption bsv-tabular" x-show="!item.isArchived">
                                            <span x-text="item.totals.kcal + ' kcal'"></span> ·
                                            <span class="nutri-text-protein" x-text="item.totals.protein_g + 'g đạm'"></span> ·
                                            <span class="nutri-text-sugar" x-text="item.totals.free_sugar_g + 'g đường'"></span> ·
                                            <span class="nutri-text-sodium" x-text="item.totals.sodium_mg + 'mg Natri'"></span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                                        <div class="btn-group btn-group-sm bsv-qty-control" role="group" aria-label="Điều chỉnh số lượng">
                                            <button type="button" class="btn bsv-qty-btn min-touch px-2" @click="updateItemQty(item.index, -1)" aria-label="Giảm">−</button>
                                            <span class="btn bsv-tray-qty-val disabled opacity-100 px-2 d-inline-flex align-items-center justify-content-center bsv-tabular" x-text="item.qty"></span>
                                            <button type="button" class="btn bsv-qty-btn min-touch px-2" :disabled="item.isArchived" @click="updateItemQty(item.index, 1)" aria-label="Tăng">+</button>
                                        </div>
                                        <button
                                            type="button"
                                            class="btn btn-outline-danger btn-sm min-touch px-2"
                                            @click="removeItem(item.index)"
                                            aria-label="Xóa món"
                                            title="Xóa món"
                                        >
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- CỘT PHẢI (5 CỘT, STICKY DESKTOP): GỢI Ý TỐI ƯU 1 CHẠM + RIÊNG TƯ -->
                <aside class="col-lg-5 bsv-analysis-sticky d-flex flex-column gap-4">
                    <div class="bsv-surface-card p-3 p-sm-4" id="analysisSmartSwapCard">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <h2 class="h6 fw-semibold bsv-ink mb-0">
                                <i class="fa-solid fa-wand-magic-sparkles bsv-accent-ink me-2" aria-hidden="true"></i>
                                Gợi ý tối ưu 1 chạm
                            </h2>
                            <span class="bsv-dish-type-pill bsv-tabular" x-text="smartSwaps.length + ' gợi ý'">0 gợi ý</span>
                        </div>
                        <p class="bsv-serving-caption mb-3">
                            Chọn lọc tối đa 3 thay đổi giúp giảm rõ rệt chỉ số vượt mức hoặc gỡ cảnh báo dị ứng mà không làm tăng rủi ro mới.
                        </p>

                        <!-- Trạng thái rỗng khi bữa sáng đã tối ưu -->
                        <div
                            class="bsv-parchment-panel p-4 text-center small"
                            x-show="smartSwaps.length === 0"
                        >
                            <i class="fa-regular fa-circle-check bsv-gi-text-low fs-4 d-block mb-2" aria-hidden="true"></i>
                            <div class="fw-semibold bsv-ink mb-1">Bữa sáng hiện tại đã khá tối ưu</div>
                            <p class="bsv-serving-caption mb-0">
                                Chưa có gợi ý đổi món nào tốt hơn trong danh mục cho khay và hồ sơ của bạn.
                            </p>
                        </div>

                        <!-- Danh sách tối đa 3 khối gợi ý phẳng (0 lồng card) -->
                        <div class="d-grid gap-3" x-show="smartSwaps.length > 0">
                            <template x-for="(swap, sIdx) in smartSwaps" :key="'swap-' + swap.swap_id + '-' + swap.line_index">
                                <div class="bsv-swap-tile p-3">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <span class="bsv-dish-type-pill bsv-accent-ink" x-text="swap.triggerLabel"></span>
                                        <span class="bsv-serving-caption" x-text="'Cho: ' + swap.sourceDishName"></span>
                                    </div>

                                    <h3 class="h6 fw-semibold bsv-ink mb-1" x-text="swap.actionTitle"></h3>
                                    <p class="bsv-serving-caption mb-2" x-text="swap.reason_vi"></p>

                                    <!-- Chips thay đổi chỉ số dự kiến -->
                                    <div class="d-flex flex-wrap gap-1 mb-3" x-show="swap.deltaChips.length > 0">
                                        <template x-for="(chip, cIdx) in swap.deltaChips" :key="'chip-' + cIdx">
                                            <span
                                                class="badge bsv-tabular"
                                                :class="{
                                                    'badge-nutri-safe': chip.tone === 'safe',
                                                    'badge-nutri-warn': chip.tone === 'warn',
                                                    'badge-nutri-neutral': chip.tone === 'neutral'
                                                }"
                                                x-text="chip.text"
                                            ></span>
                                        </template>
                                    </div>

                                    <!-- Quy tắc bắt buộc khi chọn dị ứng 'other': nhãn trung tính -->
                                    <template x-if="swap.unverified_for_other">
                                        <div class="bsv-caffeine-note small mb-3">
                                            <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>
                                            <span x-text="swap.otherNotice"></span>
                                        </div>
                                    </template>

                                    <button
                                        type="button"
                                        class="btn btn-warning btn-sm w-100 fw-semibold min-touch"
                                        @click="applySwap(swap)"
                                    >
                                        <i class="fa-solid fa-bolt me-1" aria-hidden="true"></i>
                                        Áp dụng ngay
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Ghi chú riêng tư cục bộ & nguồn tham chiếu (thuần ngôn ngữ người dùng) -->
                    <div class="bsv-aged-panel p-3 small">
                        <div class="fw-semibold bsv-ink mb-1">
                            <i class="fa-solid fa-shield-halved bsv-accent-ink me-1" aria-hidden="true"></i>
                            Riêng tư ngay trên thiết bị của bạn
                        </div>
                        <p class="bsv-serving-caption mb-0">
                            Mọi phép tính và gợi ý đổi món đều xử lý trực tiếp trên trình duyệt, không gửi hồ sơ sức khỏe lên máy chủ. Số liệu tham chiếu từ Viện Dinh dưỡng Quốc gia, không thay thế tư vấn bác sĩ.
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</section>
