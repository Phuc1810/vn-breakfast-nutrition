<?php
declare(strict_types=1);

$analysisInitConfig = [
    'allergens'        => $allergens ?? [],
    'conditions'       => $conditions ?? [],
    'qualitativeRisks' => $qualitativeRisks ?? [],
];
$menusHref = (string)($menusUrl ?? url('/menus'));
$calcHref = (string)($calculatorUrl ?? url('/calculator'));
$isStage1B = !empty($stage1BEnabled);
?>
<section
    class="py-4 py-lg-5"
    x-data="analysisPage(<?= e((string)json_encode($analysisInitConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>)"
>
    <div class="container">
        <!-- Tiêu đề & dải ngữ cảnh hồ sơ đang áp dụng -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <span class="badge bg-warning text-dark mb-2">Phân tích bữa sáng &amp; Smart Swap</span>
                <h1 class="h2 fw-bold text-light mb-1">Phân tích Khay Bữa Sáng</h1>
                <p class="text-secondary small mb-0">
                    Đánh giá 6 chỉ số dinh dưỡng theo ngưỡng 1 bữa sáng, ưu tiên an toàn dị ứng/bệnh nền lên trên cùng và gợi ý tối ưu 1 chạm.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e($menusHref) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center gap-2 px-3">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Thêm / đổi món</span>
                </a>
                <a href="<?= e($calcHref) ?>" class="btn btn-outline-light btn-sm min-touch d-inline-flex align-items-center gap-2 px-3">
                    <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                    <span x-text="profileSummary.isPersonalized ? 'Chỉnh hồ sơ ngưỡng' : 'Cá nhân hóa ngưỡng'">Cá nhân hóa ngưỡng</span>
                </a>
            </div>
        </div>

        <!-- Dải tóm tắt ngữ cảnh hồ sơ ngưỡng đang áp dụng (Chốt /grill-me #4) -->
        <div class="card bg-black bg-opacity-50 border-secondary mb-4" id="analysisProfileContextBar">
            <div class="card-body py-2 px-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 small">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span
                        class="badge"
                        :class="profileSummary.hasCustomTargets ? 'bg-info text-dark' : 'bg-secondary'"
                        x-text="profileSummary.hasCustomTargets ? 'Đang dùng ngưỡng cá nhân hóa' : 'Đang dùng ngưỡng mặc định bữa sáng'"
                    >Đang dùng ngưỡng mặc định bữa sáng</span>
                    <span class="text-light">
                        <strong x-text="profileSummary.targets.target_kcal">500</strong> kcal ·
                        Đạm <strong x-text="profileSummary.targets.target_protein_g">25</strong>g ·
                        Trần đường <strong class="nutri-text-sugar" x-text="profileSummary.targets.max_free_sugar_g">10</strong>g ·
                        Trần Natri <strong class="nutri-text-sodium" x-text="profileSummary.targets.max_sodium_mg">600</strong>mg
                    </span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 text-secondary">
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
                            <span x-text="profileSummary.conditionCount + ' nhóm bệnh nền'"></span>
                        </span>
                    </template>
                </div>
            </div>
        </div>

        <!-- EMPTY STATE khi Khay bữa sáng đang trống -->
        <div
            id="analysisEmptyState"
            class="card bg-black bg-opacity-50 border-secondary text-center py-5 px-3"
            x-show="isEmpty"
        >
            <div class="card-body mx-auto" style="max-width: 520px;">
                <div class="display-5 text-warning opacity-75 mb-3">
                    <i class="fa-solid fa-bowl-rice" aria-hidden="true"></i>
                </div>
                <h2 class="h4 fw-bold text-light mb-2">Khay bữa sáng của bạn đang trống</h2>
                <p class="text-secondary mb-4">
                    Hãy chọn ít nhất 1 món từ Từ điển Dinh dưỡng để xem biểu đồ Macro, kiểm tra cảnh báo dị ứng/bệnh nền và nhận gợi ý Smart Swap 1 chạm.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="<?= e($menusHref) ?>" class="btn btn-warning fw-semibold min-touch d-inline-flex align-items-center gap-2 px-4">
                        <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                        <span>Chọn món bữa sáng ngay</span>
                    </a>
                    <a href="<?= e($calcHref) ?>" class="btn btn-outline-light min-touch d-inline-flex align-items-center gap-2 px-4">
                        <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                        <span>Tính ngưỡng cá nhân</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- NỘI DUNG PHÂN TÍCH KHI KHAY CÓ MÓN -->
        <div x-show="!isEmpty" style="display: none;">

            <!-- =================================================================
                 1. BANNER CẢNH BÁO ĐỎ — BẮT BUỘC ĐẶT TRÊN CÙNG (ƯU TIÊN CAO HƠN ĐIỂM)
                 ================================================================= -->
            <div
                id="analysisRedSafetyBanner"
                class="alert alert-danger border-danger bg-danger bg-opacity-10 text-light mb-4"
                role="alert"
                x-show="showRedBanner"
            >
                <div class="d-flex align-items-start gap-3">
                    <div class="fs-3 text-danger flex-shrink-0 pt-1">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge badge-nutri-danger">
                                <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                CẢNH BÁO AN TOÀN MỨC ĐỎ
                            </span>
                            <h2 class="h5 fw-bold text-danger-emphasis mb-0 text-light">
                                Cần đặc biệt lưu ý trước khi dùng bữa sáng này
                            </h2>
                        </div>

                        <template x-if="conflictingAllergenLabels.length > 0">
                            <p class="mb-2 fw-semibold text-warning">
                                <i class="fa-solid fa-allergies me-1" aria-hidden="true"></i>
                                Khay có thành phần trùng chất dị ứng / không dung nạp đã khai:
                                <span x-text="conflictingAllergenLabels.join(', ')"></span>.
                            </p>
                        </template>

                        <ul class="mb-2 small ps-3">
                            <template x-for="(reason, rIdx) in redReasons" :key="'red-' + rIdx">
                                <li class="mb-1" x-text="reason.message"></li>
                            </template>
                        </ul>

                        <div class="small bg-black bg-opacity-50 border border-danger border-opacity-50 rounded p-2 mt-2">
                            <i class="fa-solid fa-store-slash text-warning me-1" aria-hidden="true"></i>
                            <strong class="text-warning">Lưu ý lây nhiễm chéo:</strong>
                            <span x-text="crossContactNotice"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Banner Cảnh báo Vàng (khi không có Đỏ) -->
            <div
                id="analysisYellowSafetyBanner"
                class="alert alert-warning border-warning bg-warning bg-opacity-10 text-light mb-4"
                role="status"
                x-show="showYellowBanner"
            >
                <div class="d-flex align-items-start gap-3">
                    <div class="fs-4 text-warning flex-shrink-0">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge badge-nutri-warn">
                                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                CẦN LƯU Ý (MỨC VÀNG)
                            </span>
                            <strong class="text-light">Một số yếu tố cần cân nhắc hoặc kiểm tra thêm</strong>
                        </div>
                        <ul class="mb-0 small ps-3 text-light opacity-90">
                            <template x-for="(reason, yIdx) in yellowReasons" :key="'yellow-' + yIdx">
                                <li class="mb-1" x-text="reason.message"></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Banner An toàn Xanh -->
            <div
                id="analysisGreenSafetyBanner"
                class="alert alert-success border-success bg-success bg-opacity-10 text-light mb-4"
                role="status"
                x-show="showGreenBanner"
            >
                <div class="d-flex align-items-center gap-3">
                    <i class="fa-solid fa-circle-check fs-4 text-success flex-shrink-0" aria-hidden="true"></i>
                    <div class="small">
                        <span class="badge badge-nutri-safe me-2">
                            <i class="fa-solid fa-check" aria-hidden="true"></i>
                            PHÙ HỢP NGƯỠNG (MỨC XANH)
                        </span>
                        <span>Các chỉ số và thành phần đã kiểm tra đều nằm trong ngưỡng bữa sáng của bạn.</span>
                    </div>
                </div>
            </div>

            <!-- Thanh Hoàn tác Smart Swap 1 chạm -->
            <template x-if="hasUndo">
                <div
                    id="analysisUndoBar"
                    class="alert alert-secondary bg-black bg-opacity-75 border-warning text-light d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-4"
                    role="status"
                >
                    <div class="small">
                        <i class="fa-solid fa-rotate-left text-warning me-2" aria-hidden="true"></i>
                        <strong class="text-warning">Đã áp dụng thay đổi:</strong>
                        <span x-text="undoReason"></span>
                    </div>
                    <button
                        type="button"
                        class="btn btn-warning btn-sm fw-semibold min-touch px-3 flex-shrink-0"
                        @click="undoSwap()"
                    >
                        <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>
                        Hoàn tác 1 chạm
                    </button>
                </div>
            </template>

            <!-- BỐ CỤC 2 CỘT: TRÁI (ĐIỂM + BIỂU ĐỒ + 6 THANH + KHAY) | PHẢI (SMART SWAP 1 CHẠM) -->
            <div class="row g-4">
                <!-- CỘT TRÁI -->
                <div class="col-lg-7 d-flex flex-column gap-4">

                    <!-- 2. VÒNG ĐIỂM CÂN BẰNG & BIỂU ĐỒ MACRO CHART.JS -->
                    <div class="row g-3">
                        <!-- Card Điểm Cân Bằng -->
                        <div class="col-md-6">
                            <div class="card bg-black bg-opacity-50 border-secondary h-100" id="analysisScoreCard">
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h2 class="h6 text-uppercase text-secondary mb-0">Điểm Cân Bằng Bữa Sáng</h2>
                                        <span class="small text-secondary" x-text="'v' + (analysis ? analysis.rules_version : '1.0')">v1.0</span>
                                    </div>

                                    <div class="d-flex align-items-center gap-3 my-2">
                                        <div
                                            class="rounded-circle d-flex flex-column align-items-center justify-content-center flex-shrink-0"
                                            style="width: 96px; height: 96px; border: 5px solid;"
                                            :style="'border-color: ' + scoreHeadline.ringColor"
                                        >
                                            <span class="fs-2 fw-bold lh-1 text-light" x-text="analysis ? analysis.balance_score : 0">0</span>
                                            <span class="small text-secondary">/ 100</span>
                                        </div>
                                        <div>
                                            <span class="badge mb-2 text-wrap text-start" :class="scoreHeadline.badgeClass" x-text="scoreHeadline.label"></span>
                                            <p class="small text-secondary mb-0" x-text="scoreHeadline.subtext"></p>
                                        </div>
                                    </div>

                                    <template x-if="analysis && analysis.low_energy_warning">
                                        <div class="small text-warning bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded p-2 mt-2">
                                            <i class="fa-solid fa-bolt me-1" aria-hidden="true"></i>
                                            Cảnh báo: bữa sáng đang ≤ 35% mục tiêu Calo — có thể gây thiếu năng lượng buổi sáng.
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Card Biểu đồ Macro Chart.js + Bảng chú thích HTML dự phòng -->
                        <div class="col-md-6">
                            <div class="card bg-black bg-opacity-50 border-secondary h-100" id="analysisMacroCard">
                                <div class="card-body">
                                    <h2 class="h6 text-uppercase text-secondary mb-3">Tỉ lệ Năng lượng Macro</h2>
                                    <div class="row align-items-center g-3">
                                        <div class="col-6 d-flex justify-content-center">
                                            <div style="width: 130px; height: 130px; position: relative;" x-show="chartAvailable">
                                                <canvas x-ref="macroChartCanvas" aria-label="Biểu đồ tỉ lệ Protein, Carb, Fat"></canvas>
                                            </div>
                                            <div class="small text-secondary text-center py-4" x-show="!chartAvailable" style="display: none;">
                                                <i class="fa-solid fa-chart-pie d-block fs-4 mb-1 text-warning" aria-hidden="true"></i>
                                                <span>Đang hiển thị số liệu trực tiếp</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <ul class="list-unstyled small mb-0 d-grid gap-2">
                                                <li class="d-flex align-items-center justify-content-between">
                                                    <span class="d-flex align-items-center gap-2">
                                                        <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: var(--nutri-protein);"></span>
                                                        <span>Đạm</span>
                                                    </span>
                                                    <strong class="nutri-text-protein" x-text="macroSummary.protein + '%'">0%</strong>
                                                </li>
                                                <li class="d-flex align-items-center justify-content-between">
                                                    <span class="d-flex align-items-center gap-2">
                                                        <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: var(--nutri-carb);"></span>
                                                        <span>Tinh bột</span>
                                                    </span>
                                                    <strong class="nutri-text-carb" x-text="macroSummary.carb + '%'">0%</strong>
                                                </li>
                                                <li class="d-flex align-items-center justify-content-between">
                                                    <span class="d-flex align-items-center gap-2">
                                                        <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background: var(--nutri-fat);"></span>
                                                        <span>Chất béo</span>
                                                    </span>
                                                    <strong class="nutri-text-fat" x-text="macroSummary.fat + '%'">0%</strong>
                                                </li>
                                            </ul>
                                            <div class="text-secondary mt-2" style="font-size: 0.72rem;">
                                                Mục tiêu chuẩn: 20% Đạm · 55% Carb · 25% Béo
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. HỘP ƯỚC TÍNH GIẢM NATRI CHO MÓN NƯỚC VIỆT + NÚT 1 CHẠM (Chốt /grill-me #2) -->
                    <template x-if="brothReductionEstimate">
                        <div
                            id="analysisBrothTipCard"
                            class="card bg-info bg-opacity-10 border-info border-opacity-50 text-light"
                        >
                            <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                <div>
                                    <div class="small fw-semibold text-info mb-1">
                                        <i class="fa-solid fa-spoon me-1" aria-hidden="true"></i>
                                        Mẹo giảm muối thực tế cho món nước Việt (không húp hết nước dùng)
                                    </div>
                                    <p class="small mb-0">
                                        Nếu không húp hết nước dùng, tổng Natri cả Khay ước tính giảm
                                        <strong class="text-success" x-text="'−' + brothReductionEstimate.savedSodium + ' mg'"></strong>,
                                        từ <span x-text="brothReductionEstimate.currentTotalSodium + ' mg'"></span>
                                        xuống còn <strong class="text-warning" x-text="brothReductionEstimate.estimatedTotalSodium + ' mg'"></strong>
                                        <span class="text-secondary" x-text="'(trần ' + brothReductionEstimate.maxSodium + ' mg)'"></span>.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="btn btn-info btn-sm text-dark fw-semibold min-touch px-3 flex-shrink-0"
                                    @click="applyBrothReduction()"
                                >
                                    <i class="fa-solid fa-wand-magic-sparkles me-1" aria-hidden="true"></i>
                                    Bật không húp hết nước dùng
                                </button>
                            </div>
                        </div>
                    </template>

                    <!-- 4. 6 THANH TIẾN ĐỘ ĐỐI CHIẾU NGƯỠNG BỮA SÁNG -->
                    <div class="card bg-black bg-opacity-50 border-secondary" id="analysisProgressBarsCard">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 text-uppercase text-secondary mb-0">Chi tiết 6 chỉ số dinh dưỡng</h2>
                                <span class="small text-secondary">Đánh giá theo ngưỡng 1 bữa sáng</span>
                            </div>

                            <div class="d-grid gap-3">
                                <template x-for="bar in progressBars" :key="bar.key">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-baseline small mb-1 gap-2">
                                            <div>
                                                <span class="fw-semibold text-light" x-text="bar.label"></span>
                                                <span
                                                    class="badge ms-1"
                                                    :class="{
                                                        'badge-nutri-safe': bar.status === 'safe',
                                                        'badge-nutri-warn': bar.status === 'warn',
                                                        'badge-nutri-danger': bar.status === 'danger'
                                                    }"
                                                    x-text="bar.statusText"
                                                ></span>
                                            </div>
                                            <div class="text-end">
                                                <strong :class="bar.textClass" x-text="bar.actual + ' ' + bar.unit"></strong>
                                                <span class="text-secondary" x-text="' / ' + bar.target + ' ' + bar.unit + ' (' + bar.pct + '%)'"></span>
                                            </div>
                                        </div>
                                        <div class="progress bg-dark border border-secondary border-opacity-50" style="height: 10px;" role="progressbar" :aria-valuenow="bar.pct" aria-valuemin="0" aria-valuemax="100">
                                            <div
                                                class="progress-bar"
                                                :class="bar.barClass"
                                                :style="'width: ' + bar.barWidth + '%'"
                                            ></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- 5. DANH SÁCH MÓN TRONG KHAY (QUẢN LÝ TẠI CHỖ) -->
                    <div class="card bg-black bg-opacity-50 border-secondary" id="analysisTrayListCard">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 text-uppercase text-secondary mb-0">
                                    Món đang có trong Khay (<span x-text="tray ? tray.totalUnits : 0">0</span> đơn vị)
                                </h2>
                                <button
                                    type="button"
                                    class="btn btn-link btn-sm text-secondary text-decoration-none p-0"
                                    @click="clearTray()"
                                >
                                    <i class="fa-solid fa-broom me-1" aria-hidden="true"></i>Xóa hết Khay
                                </button>
                            </div>

                            <div class="d-grid gap-2">
                                <template x-for="item in enrichedItems" :key="'line-' + item.index + '-' + item.dish_id">
                                    <div class="p-2 rounded bg-dark bg-opacity-75 border border-secondary d-flex align-items-center gap-3">
                                        <img
                                            :src="item.image_src"
                                            :alt="item.name_vi"
                                            width="56"
                                            height="56"
                                            class="rounded object-fit-cover flex-shrink-0"
                                            data-fallback-dish
                                        >
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="fw-semibold text-warning text-truncate" x-text="item.name_vi"></div>
                                            <template x-if="item.isArchived">
                                                <span class="badge badge-nutri-warn small">Món không còn khả dụng</span>
                                            </template>
                                            <template x-if="!item.isArchived && item.modifier_labels.length > 0">
                                                <div class="d-flex flex-wrap gap-1 my-1">
                                                    <template x-for="(lbl, mIdx) in item.modifier_labels" :key="'ml-' + mIdx">
                                                        <span class="badge bg-secondary bg-opacity-50 fw-normal" x-text="lbl"></span>
                                                    </template>
                                                </div>
                                            </template>
                                            <div class="small text-secondary" x-show="!item.isArchived">
                                                <span x-text="item.totals.kcal + ' kcal'"></span> ·
                                                <span class="nutri-text-protein" x-text="item.totals.protein_g + 'g đạm'"></span> ·
                                                <span class="nutri-text-sugar" x-text="item.totals.free_sugar_g + 'g đường'"></span> ·
                                                <span class="nutri-text-sodium" x-text="item.totals.sodium_mg + 'mg Na'"></span>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                            <div class="btn-group btn-group-sm" role="group" aria-label="Điều chỉnh số lượng">
                                                <button type="button" class="btn btn-outline-secondary min-touch py-0 px-2" @click="updateItemQty(item.index, -1)" aria-label="Giảm">−</button>
                                                <span class="btn btn-dark border-secondary disabled opacity-100 py-0 px-2 d-inline-flex align-items-center" x-text="item.qty"></span>
                                                <button type="button" class="btn btn-outline-secondary min-touch py-0 px-2" :disabled="item.isArchived" @click="updateItemQty(item.index, 1)" aria-label="Tăng">+</button>
                                            </div>
                                            <button
                                                type="button"
                                                class="btn btn-outline-danger btn-sm min-touch"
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
                </div>

                <!-- CỘT PHẢI: GỢI Ý SMART SWAP 1 CHẠM -->
                <div class="col-lg-5 d-flex flex-column gap-4">
                    <div class="card bg-black bg-opacity-50 border-warning border-opacity-50" id="analysisSmartSwapCard">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h2 class="h5 fw-bold text-warning mb-0">
                                    <i class="fa-solid fa-wand-magic-sparkles me-2" aria-hidden="true"></i>
                                    Gợi ý Smart Swap 1 chạm
                                </h2>
                                <span class="badge bg-warning text-dark" x-text="smartSwaps.length + ' gợi ý'">0 gợi ý</span>
                            </div>
                            <p class="small text-secondary mb-3">
                                Chỉ hiển thị tối đa 3 gợi ý thật sự giảm chỉ số vượt ngưỡng (≥ 15%) hoặc gỡ cảnh báo mà không phát sinh chỉ số Đỏ mới hay xung đột dị ứng đã khai.
                            </p>

                            <!-- Trạng thái rỗng khi không có swap tốt hơn -->
                            <div
                                class="p-3 rounded bg-dark bg-opacity-75 border border-secondary text-center small text-secondary"
                                x-show="smartSwaps.length === 0"
                            >
                                <i class="fa-regular fa-circle-check text-success fs-4 d-block mb-2" aria-hidden="true"></i>
                                <div class="fw-semibold text-light mb-1">Hiện chưa có gợi ý thay thế tối ưu hơn</div>
                                <div>
                                    Khay bữa sáng hiện tại đã khá ổn hoặc không còn lựa chọn thay thế phù hợp hơn trong danh mục cho hồ sơ của bạn.
                                </div>
                            </div>

                            <!-- Danh sách tối đa 3 thẻ Smart Swap -->
                            <div class="d-grid gap-3" x-show="smartSwaps.length > 0">
                                <template x-for="(swap, sIdx) in smartSwaps" :key="'swap-' + swap.swap_id + '-' + swap.line_index">
                                    <div class="card bg-dark border-secondary">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50" x-text="swap.triggerLabel"></span>
                                                <span class="small text-secondary" x-text="'Cho: ' + swap.sourceDishName"></span>
                                            </div>

                                            <h3 class="h6 fw-bold text-light mb-1" x-text="swap.actionTitle"></h3>
                                            <p class="small text-secondary mb-2" x-text="swap.reason_vi"></p>

                                            <!-- Chips thay đổi chỉ số dự kiến -->
                                            <div class="d-flex flex-wrap gap-1 mb-2" x-show="swap.deltaChips.length > 0">
                                                <template x-for="(chip, cIdx) in swap.deltaChips" :key="'chip-' + cIdx">
                                                    <span
                                                        class="badge fw-normal"
                                                        :class="{
                                                            'badge-nutri-safe': chip.tone === 'safe',
                                                            'badge-nutri-warn': chip.tone === 'warn',
                                                            'bg-secondary bg-opacity-50 text-light': chip.tone === 'neutral'
                                                        }"
                                                        x-text="chip.text"
                                                    ></span>
                                                </template>
                                            </div>

                                            <!-- Quy tắc bắt buộc khi chọn dị ứng 'other': nhãn trung tính, không khẳng định "an toàn" -->
                                            <template x-if="swap.unverified_for_other">
                                                <div class="small bg-warning bg-opacity-10 border border-warning border-opacity-50 rounded p-2 mb-2 text-warning">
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
                                                Áp dụng ngay (1 chạm)
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Ghi chú Mốc 1A vs Mốc 1B (Chốt /grill-me #3: ẩn hẳn nút Ghi Nhật ký ở Mốc 1A) -->
                    <?php if (!$isStage1B): ?>
                        <div class="card bg-black bg-opacity-25 border-secondary small text-secondary">
                            <div class="card-body py-3">
                                <div class="fw-semibold text-light mb-1">
                                    <i class="fa-solid fa-lock-open text-warning me-1" aria-hidden="true"></i>
                                    Mốc 1A — Miễn phí 100%, không cần đăng nhập
                                </div>
                                <p class="mb-0">
                                    Toàn bộ thao tác phân tích &amp; Smart Swap được tính tức thì ngay trên trình duyệt của bạn và không gửi dữ liệu sức khỏe lên máy chủ. Tính năng lưu Nhật ký bữa sáng dài hạn sẽ mở ở Mốc 1B.
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Nhắc lại lưu ý lây nhiễm chéo & miễn trừ y tế -->
                    <div class="small text-secondary px-1">
                        <i class="fa-solid fa-circle-info text-warning me-1" aria-hidden="true"></i>
                        Số liệu mang tính ước lượng tham khảo theo khẩu phần tiêu chuẩn từ Viện Dinh dưỡng Quốc gia, không thay thế tư vấn bác sĩ.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
