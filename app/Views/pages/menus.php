<?php
declare(strict_types=1);
/**
 * @var array<int, array<string, mixed>> $initialDishes
 * @var array<string, array{label: string, kind: string, note: string}> $allergens
 * @var array<string, string> $conditions
 * @var array<string, mixed> $rulesConfig
 * @var string $reportErrorBase
 */
$menusInitJson = json_encode([
    'initialDishes'   => $initialDishes,
    'rulesConfig'     => $rulesConfig,
    'allergensMeta'   => $allergens,
    'conditionsMeta'  => $conditions,
    'reportErrorBase' => $reportErrorBase,
    'menusBaseUrl'    => url('/menus'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$dishTypeLabels = [
    'soup'  => 'Món nước',
    'dry'   => 'Món khô',
    'drink' => 'Đồ uống',
];
$regionLabels = [
    'north'      => 'Miền Bắc',
    'central'    => 'Miền Trung',
    'south'      => 'Miền Nam',
    'nationwide' => 'Toàn quốc',
];
?>
<section
    class="pb-5"
    x-data="menusPage(<?= e((string)$menusInitJson) ?>)"
    x-init="init()"
>
    <!-- PHƯƠNG ÁN 3: FULL-BLEED EDITORIAL MASTHEAD TRÀN SAU ADAPTIVE HEADER -->
    <div class="bsv-menus-masthead">
        <img
            src="<?= e(asset('assets/img/anh_nen_tu_dien.jpg')) ?>"
            alt=""
            class="bsv-menus-masthead-img"
            fetchpriority="high"
            decoding="async"
            aria-hidden="true"
        >
        <div class="bsv-menus-masthead-scrim" aria-hidden="true"></div>
        <div class="container position-relative z-2 bsv-menus-masthead-stage">
            <div class="text-center bsv-menus-masthead-copy">
                <h1 class="bsv-menus-masthead-title mb-3">
                    Từ điển <em>món sáng Việt</em>
                </h1>
                <p class="bsv-menus-masthead-lead mb-0">
                    Hiểu rõ từng bát phở, ổ bánh mì đến ly cà phê sáng — tùy biến đúng cách gọi ngoài quán để ăn ngon miệng mà vẫn trọn ngưỡng dinh dưỡng.
                </p>
                <template x-if="guestProfile.allergen_declared">
                    <div class="d-flex justify-content-center mt-3">
                        <a href="<?= e(url('/calculator')) ?>" class="btn btn-sm min-touch bsv-menus-masthead-cta d-inline-flex align-items-center px-3 fw-semibold">
                            <i class="fa-solid fa-sliders me-2" aria-hidden="true"></i>
                            <span>Cập nhật hồ sơ &amp; dị ứng</span>
                        </a>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <div class="container bsv-menus-overlap-body">

        <!-- Toast phản hồi sau khi thêm vào Khay -->
        <template x-if="addedToast">
            <div class="alert alert-success py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
                <div>
                    <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
                    <span x-text="addedToast"></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-warning btn-sm min-touch px-3" data-bs-toggle="offcanvas" data-bs-target="#breakfastTrayOffcanvas">
                        Mở Khay sáng
                    </button>
                    <button type="button" class="btn-close min-touch" @click="addedToast = ''" aria-label="Đóng"></button>
                </div>
            </div>
        </template>

        <!-- Chip thông báo đang áp dụng Gợi ý bữa sáng nhanh -->
        <template x-if="quickFilterApplied">
            <div class="alert alert-warning py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
                <div>
                    <i class="fa-solid fa-wand-magic-sparkles me-1" aria-hidden="true"></i>
                    Đang áp dụng bộ lọc từ <strong>Gợi ý bữa sáng nhanh</strong>: <span x-text="quickFilterSummary"></span>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm min-touch px-3" @click="resetFilters()">Xóa lọc</button>
            </div>
        </template>

        <!-- Dải nhắc dị ứng cấp trang (hiện đúng 1 lần khi khách chưa khai dị ứng — tránh lặp 55 lần trên thẻ) -->
        <template x-if="!guestProfile.allergen_declared">
            <div class="bsv-menus-allergy-strip px-3 py-2 px-sm-4 py-sm-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3" role="status">
                <div class="small d-flex align-items-start gap-2">
                    <i class="fa-solid fa-shield-halved bsv-accent-ink mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <span>
                        <strong class="bsv-ink">Bạn chưa cho biết về dị ứng thực phẩm</strong> — hãy chọn nhanh để hệ thống lọc và gợi ý chính xác món phù hợp nhất cho bạn.
                    </span>
                </div>
                <a href="<?= e(url('/calculator') . '#allergenSection') ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center justify-content-center px-3 flex-shrink-0">
                    Cập nhật ngay →
                </a>
            </div>
        </template>

        <!-- THANH LỌC 2 TẦNG — WARM PARCHMENT -->
        <div class="bsv-menus-filter-bar p-3 p-sm-4 mb-4">
            <!-- Hàng 4 Pill Tab Nhóm món 1 chạm (loại bỏ trùng lặp với Dạng món) -->
            <div class="bsv-cat-tabs mb-3" role="group" aria-label="Chọn nhóm món sáng">
                <button
                    type="button"
                    class="bsv-cat-tab"
                    :class="{ 'is-active': category === 'all' }"
                    :aria-pressed="category === 'all' ? 'true' : 'false'"
                    @click="selectCategory('all')"
                >
                    <span>Tất cả</span>
                    <span class="bsv-cat-count bsv-tabular" x-text="categoryCounts.all"><?= count($initialDishes) ?></span>
                </button>
                <button
                    type="button"
                    class="bsv-cat-tab"
                    :class="{ 'is-active': category === 'noodles' }"
                    :aria-pressed="category === 'noodles' ? 'true' : 'false'"
                    @click="selectCategory('noodles')"
                >
                    <span>Bún / Phở / Mì</span>
                    <span class="bsv-cat-count bsv-tabular" x-text="categoryCounts.noodles"></span>
                </button>
                <button
                    type="button"
                    class="bsv-cat-tab"
                    :class="{ 'is-active': category === 'bread-rice' }"
                    :aria-pressed="category === 'bread-rice' ? 'true' : 'false'"
                    @click="selectCategory('bread-rice')"
                >
                    <span>Bánh mì / Xôi / Cháo</span>
                    <span class="bsv-cat-count bsv-tabular" x-text="categoryCounts['bread-rice']"></span>
                </button>
                <button
                    type="button"
                    class="bsv-cat-tab"
                    :class="{ 'is-active': category === 'drinks' }"
                    :aria-pressed="category === 'drinks' ? 'true' : 'false'"
                    @click="selectCategory('drinks')"
                >
                    <span>Đồ uống sáng</span>
                    <span class="bsv-cat-count bsv-tabular" x-text="categoryCounts.drinks"></span>
                </button>
            </div>

            <!-- Tầng 1: Search không dấu, Dạng món (Nước/Khô), Sắp xếp, Lọc sức khỏe -->
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="bsv-search-wrap">
                        <i class="fa-solid fa-magnifying-glass bsv-search-icon" aria-hidden="true"></i>
                        <input
                            type="search"
                            class="form-control min-touch"
                            placeholder="Tìm món không dấu (vd: pho bo, bun bo, ca phe)..."
                            x-model="search"
                            @input="resetPagination()"
                            aria-label="Tìm kiếm món sáng"
                        >
                    </div>
                </div>

                <div class="col-6 col-md-2">
                    <select
                        class="form-select min-touch small"
                        x-model="dishType"
                        @change="resetPagination()"
                        :disabled="category === 'drinks'"
                        aria-label="Lọc món nước hay khô"
                    >
                        <option value="all" x-text="category === 'drinks' ? 'Đồ uống' : 'Mọi dạng món'">Mọi dạng món</option>
                        <option value="soup">Món nước</option>
                        <option value="dry">Món khô</option>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <select class="form-select min-touch small" x-model="sortBy" @change="resetPagination()" aria-label="Sắp xếp món">
                        <option value="fit">Phù hợp nhất trước</option>
                        <option value="kcal_asc">Ít Calo nhất</option>
                        <option value="protein_desc">Giàu Đạm nhất</option>
                        <option value="sugar_asc">Ít Đường nhất</option>
                        <option value="sodium_asc">Ít Natri nhất</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <button
                        type="button"
                        class="btn w-100 min-touch small"
                        :class="showAdvancedFilters ? 'btn-warning' : 'btn-outline-warning'"
                        :aria-expanded="showAdvancedFilters ? 'true' : 'false'"
                        aria-controls="menusAdvancedFilters"
                        @click="showAdvancedFilters = !showAdvancedFilters"
                    >
                        <i class="fa-solid fa-filter me-1" aria-hidden="true"></i>
                        <span x-text="showAdvancedFilters ? 'Ẩn lọc sức khỏe' : 'Lọc sức khỏe'">Lọc sức khỏe</span>
                    </button>
                </div>
            </div>

            <!-- Tầng 2: Vùng miền, GI, Nhãn dinh dưỡng, Dị ứng & Bệnh nền (mở mượt CSS Grid) -->
            <div
                id="menusAdvancedFilters"
                class="bsv-adv-collapse"
                :class="{ 'is-open': showAdvancedFilters }"
                :aria-hidden="showAdvancedFilters ? 'false' : 'true'"
            >
                <div class="bsv-adv-collapse-inner">
                    <div class="mt-3 pt-3 border-top">
                <div class="row g-3 align-items-end mb-3">
                    <div class="col-6 col-md-3">
                        <label class="form-label small bsv-muted-ink mb-1">Vùng miền</label>
                        <select class="form-select form-select-sm min-touch" x-model="region" @change="resetPagination()" aria-label="Lọc theo vùng miền">
                            <option value="all">3 miền</option>
                            <option value="north">Miền Bắc</option>
                            <option value="central">Miền Trung</option>
                            <option value="south">Miền Nam</option>
                            <option value="nationwide">Phổ biến toàn quốc</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small bsv-muted-ink mb-1">Chỉ số đường huyết (GI)</label>
                        <select class="form-select form-select-sm min-touch" x-model="giLevel" @change="resetPagination()" aria-label="Lọc theo chỉ số GI">
                            <option value="all">Mọi mức GI</option>
                            <option value="low">GI Thấp</option>
                            <option value="medium">GI Trung bình</option>
                            <option value="high">GI Cao</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label small bsv-muted-ink mb-1">Nhãn dinh dưỡng nhanh</label>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="bsv-filter-chip" :class="{ 'is-active': selectedTags.includes('high_protein') }" @click="toggleTagFilter('high_protein')">Giàu đạm</button>
                            <button type="button" class="bsv-filter-chip" :class="{ 'is-active': selectedTags.includes('low_sugar') }" @click="toggleTagFilter('low_sugar')">Ít đường</button>
                            <button type="button" class="bsv-filter-chip" :class="{ 'is-active': selectedTags.includes('stomach_friendly') }" @click="toggleTagFilter('stomach_friendly')">Êm dạ dày</button>
                            <button type="button" class="bsv-filter-chip" :class="{ 'is-active': selectedTags.includes('light') }" @click="toggleTagFilter('light')">Nhẹ bụng</button>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2 border-top">
                    <!-- Công tắc cá nhân hóa chỉ hiện khi hồ sơ thực sự có dữ liệu lọc được (0 công tắc chết) -->
                    <template x-if="hasFilterableAllergies || hasProfileConditions">
                        <div class="d-flex flex-wrap gap-3">
                            <template x-if="hasFilterableAllergies">
                                <label class="form-check form-switch small mb-0 d-flex align-items-center gap-2 min-touch bsv-body-ink" style="cursor: pointer;">
                                    <input class="form-check-input mt-0" type="checkbox" x-model="onlySafeAllergens" @change="resetPagination()">
                                    <span>
                                        Ẩn món chứa chất tôi dị ứng
                                        <span class="bsv-muted-ink">(<span x-text="activeAllergiesSummary"></span>)</span>
                                    </span>
                                </label>
                            </template>
                            <template x-if="hasProfileConditions">
                                <label class="form-check form-switch small mb-0 d-flex align-items-center gap-2 min-touch bsv-body-ink" style="cursor: pointer;">
                                    <input class="form-check-input mt-0" type="checkbox" x-model="hideRedConditions" @change="resetPagination()">
                                    <span>
                                        Ẩn món cần tránh theo bệnh nền
                                        <span class="bsv-muted-ink">(<span x-text="activeConditionsSummary"></span>)</span>
                                    </span>
                                </label>
                            </template>
                        </div>
                    </template>

                    <!-- Trạng thái 1: Chưa lập hồ sơ -> hiện dòng hướng dẫn khám phá tính năng -->
                    <template x-if="!guestProfile.allergen_declared">
                        <div class="small bsv-muted-ink d-flex align-items-center gap-2">
                            <i class="fa-solid fa-shield-halved bsv-accent-ink flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                Thiết lập dị ứng &amp; bệnh nền tại
                                <a href="<?= e(url('/calculator')) ?>" class="bsv-footer-link-accent">Tính ngưỡng</a>
                                để mở khóa bộ lọc tự động ẩn món xung đột.
                            </span>
                        </div>
                    </template>

                    <!-- Trạng thái 2: Đã lập hồ sơ nhưng không có dị ứng cụ thể & bệnh nền cần ẩn -->
                    <template x-if="guestProfile.allergen_declared && !hasFilterableAllergies && !hasProfileConditions">
                        <div class="small bsv-muted-ink d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-check nutri-text-safe flex-shrink-0" aria-hidden="true"></i>
                            <span>
                                <span x-show="!hasOnlyOtherAllergy">Hồ sơ hiện không ghi nhận dị ứng hay bệnh nền cần ẩn tự động</span>
                                <span x-show="hasOnlyOtherAllergy">Với chất cần tránh khác ngoài 10 nhóm chuẩn, hãy hỏi trực tiếp người bán trước khi ăn</span>
                                — <a href="<?= e(url('/calculator')) ?>" class="bsv-footer-link-accent">Cập nhật hồ sơ</a>.
                            </span>
                        </div>
                    </template>

                    <button type="button" class="btn btn-link btn-sm bsv-footer-link-accent p-0 min-touch d-inline-flex align-items-center" @click="resetFilters()">
                        <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>Đặt lại toàn bộ lọc
                    </button>
                    </div>
                </div>
            </div>
        </div>
        </div>

        <!-- Số lượng kết quả & chú thích ngưỡng -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small bsv-muted-ink mb-3">
            <span>
                Hiển thị
                <strong class="bsv-ink bsv-tabular" x-text="visibleEntries.length"><?= count($initialDishes) ?></strong><template x-if="remainingCount > 0"><span> / <strong class="bsv-ink bsv-tabular" x-text="filteredEntries.length"></strong></span></template>
                món sáng
            </span>
            <span>Đánh giá theo ngưỡng 1 bữa sáng của bạn</span>
        </div>

        <!-- Trạng thái không tìm thấy món -->
        <div class="bsv-empty-state text-center py-5 px-3" x-show="filteredEntries.length === 0" style="display: none;">
            <i class="fa-solid fa-magnifying-glass fa-2x bsv-muted-ink mb-3" aria-hidden="true"></i>
            <p class="bsv-body-ink mb-3">Không có món sáng nào khớp bộ lọc hiện tại.</p>
            <button type="button" class="btn btn-outline-warning btn-sm min-touch px-4" @click="resetFilters()">Xóa bộ lọc để xem tất cả món</button>
        </div>

        <!-- LƯỚI THẺ MÓN SÁNG (REACTIVE — LOAD MORE 12 MÓN/LƯỢT + STAGGER 3 CỘT) -->
        <div class="row g-4" x-show="filteredEntries.length > 0">
            <template x-for="(entry, idx) in visibleEntries" :key="entry.dish.id">
                <div class="col-md-6 col-lg-4 bsv-menu-card-item" :class="'bsv-card-col-' + (idx % 3)">
                    <article class="bsv-dish-card h-100 d-flex flex-column">
                        <div class="dish-card-media" :data-dish-type="entry.dish.dish_type">
                            <a :href="detailUrl(entry.dish.slug)" :aria-label="'Xem chi tiết ' + entry.dish.name_vi">
                                <img
                                    :src="entry.dish.image_src"
                                    :alt="entry.dish.name_vi"
                                    loading="lazy"
                                    data-fallback-dish
                                >
                            </a>
                            <!-- Huy hiệu An toàn (luôn có icon + nhãn chữ WCAG AA) -->
                            <div class="bsv-card-badge-slot">
                                <span
                                    class="badge"
                                    :class="{
                                        'badge-nutri-safe': entry.badgeVariant === 'safe',
                                        'badge-nutri-warn': entry.badgeVariant === 'warn',
                                        'badge-nutri-danger': entry.badgeVariant === 'danger',
                                        'badge-nutri-neutral': entry.badgeVariant === 'neutral'
                                    }"
                                >
                                    <i
                                        class="fa-solid"
                                        :class="{
                                            'fa-circle-check': entry.badgeVariant === 'safe',
                                            'fa-triangle-exclamation': entry.badgeVariant === 'warn',
                                            'fa-circle-xmark': entry.badgeVariant === 'danger',
                                            'fa-shield-halved': entry.badgeVariant === 'neutral'
                                        }"
                                        aria-hidden="true"
                                    ></i>
                                    <span x-text="entry.badgeLabel"></span>
                                </span>
                            </div>
                        </div>

                        <div class="p-3 p-sm-4 d-flex flex-column flex-grow-1">
                            <!-- Dòng meta Loại món · Vùng miền đồng bộ với Trang chủ -->
                            <div class="small bsv-muted-ink mb-1">
                                <span x-text="dishTypeLabel(entry.dish.dish_type)"></span>
                                <span class="bsv-accent-ink mx-1" aria-hidden="true">·</span>
                                <span x-text="regionLabel(entry.dish.region)"></span>
                            </div>

                            <h2 class="h5 fw-semibold mb-1">
                                <a :href="detailUrl(entry.dish.slug)" class="bsv-dish-title-link" x-text="entry.dish.name_vi"></a>
                            </h2>

                            <!-- Chỉ hiển thị lý do cụ thể của từng món (không lặp 55 lần thông báo cấp trang) -->
                            <template x-if="entry.showCardSubLabel">
                                <div class="small fw-medium mb-2" :class="{
                                    'nutri-text-safe': entry.badgeVariant === 'safe',
                                    'nutri-text-warn': entry.badgeVariant === 'warn',
                                    'nutri-text-danger': entry.badgeVariant === 'danger'
                                }" x-text="entry.subLabel"></div>
                            </template>

                            <template x-if="entry.hasCaffeineTag">
                                <p class="bsv-caffeine-note mb-2">
                                    <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>Nên dùng kèm món ăn nếu bạn đau dạ dày.
                                </p>
                            </template>

                            <!-- 4 chỉ số cốt lõi trên nền Parchment -->
                            <div class="bsv-dish-metrics p-2 px-3 small mt-auto mb-2">
                                <div class="row g-2 bsv-tabular">
                                    <div class="col-6">
                                        <span class="bsv-muted-ink">Calo:</span>
                                        <strong class="bsv-ink" x-text="entry.dish.kcal + ' kcal'"></strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="bsv-muted-ink">Đạm:</span>
                                        <strong class="nutri-text-protein" x-text="entry.dish.protein_g + ' g'"></strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="bsv-muted-ink">Đường:</span>
                                        <strong class="nutri-text-sugar" x-text="entry.dish.free_sugar_g + ' g'"></strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="bsv-muted-ink">Natri:</span>
                                        <strong class="nutri-text-sodium" x-text="entry.dish.sodium_mg + ' mg'"></strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Chú thích khẩu phần tham chiếu đặt ngay dưới số liệu -->
                            <p class="bsv-serving-caption mb-3" x-text="entry.dish.serving_desc"></p>

                            <button
                                type="button"
                                class="btn btn-warning btn-sm fw-semibold w-100 min-touch d-inline-flex align-items-center justify-content-center gap-2"
                                @click="openCustomize(entry.dish)"
                            >
                                <i
                                    class="fa-solid"
                                    :class="(entry.dish.modifiers && entry.dish.modifiers.length > 0) ? 'fa-sliders' : 'fa-utensils'"
                                    aria-hidden="true"
                                ></i>
                                <span x-text="(entry.dish.modifiers && entry.dish.modifiers.length > 0) ? 'Tùy biến & Thêm' : 'Xem & Thêm vào Khay'">Tùy biến &amp; Thêm</span>
                            </button>
                        </div>
                    </article>
                </div>
            </template>
        </div>

        <!-- Phân trang tăng dần (Load More 12 món/lượt + thanh tiến độ) -->
        <div class="bsv-load-more-box mt-4 pt-2" x-show="remainingCount > 0" style="display: none;">
            <div class="small bsv-muted-ink bsv-tabular">
                Đã hiển thị <strong class="bsv-ink" x-text="visibleEntries.length"></strong> / <strong class="bsv-ink" x-text="filteredEntries.length"></strong> món sáng
            </div>
            <div class="bsv-load-progress-track" aria-hidden="true">
                <div class="bsv-load-progress-fill" :style="'width: ' + visibleProgressPct + '%'"></div>
            </div>
            <button
                type="button"
                class="btn btn-outline-warning min-touch px-4 d-inline-flex align-items-center gap-2"
                @click="loadMore()"
            >
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Xem thêm <span class="bsv-tabular" x-text="nextLoadCount"></span> món</span>
            </button>
        </div>

        <!-- SSR Fallback cho trình duyệt / bot không chạy JS -->
        <noscript>
            <div class="row g-4 mt-2">
                <?php foreach ($initialDishes as $dish): ?>
                    <?php
                        $typeText = $dishTypeLabels[(string)($dish['dish_type'] ?? 'dry')] ?? 'Món sáng';
                        $regionText = $regionLabels[(string)($dish['region'] ?? 'nationwide')] ?? 'Toàn quốc';
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="bsv-dish-card h-100 p-3">
                            <div class="small bsv-muted-ink mb-1">
                                <?= e($typeText) ?> <span class="bsv-accent-ink mx-1" aria-hidden="true">·</span> <?= e($regionText) ?>
                            </div>
                            <h2 class="h5 fw-semibold mb-1">
                                <a href="<?= e(url('/menus/' . rawurlencode((string)$dish['slug']))) ?>" class="bsv-dish-title-link">
                                    <?= e((string)$dish['name_vi']) ?>
                                </a>
                            </h2>
                            <p class="bsv-serving-caption mb-2"><?= e((string)$dish['serving_desc']) ?></p>
                            <div class="small bsv-tabular bsv-body-ink">
                                <?= e(formatNumber((float)$dish['kcal'])) ?> kcal ·
                                Đạm <?= e(formatNumber((float)$dish['protein_g'])) ?>g ·
                                Đường <?= e(formatNumber((float)$dish['free_sugar_g'])) ?>g ·
                                Natri <?= e(formatNumber((int)$dish['sodium_mg'], 0)) ?>mg
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </noscript>
    </div>

    <!-- MODAL TÙY BIẾN REAL-TIME — WARM PARCHMENT -->
    <div class="modal fade" id="dishCustomizeModal" tabindex="-1" aria-labelledby="dishCustomizeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content bsv-modal-surface">
                <div class="modal-header bsv-modal-header">
                    <div>
                        <h5 class="bsv-modal-title mb-1" id="dishCustomizeModalLabel" x-text="activeDish ? activeDish.name_vi : 'Tùy biến món ăn'"></h5>
                        <div class="bsv-serving-caption" x-text="activeDish ? activeDish.serving_desc : ''"></div>
                    </div>
                    <button type="button" class="btn-close min-touch" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <div class="modal-body" x-show="activeDish && modalEval">
                    <!-- Cảnh báo Đỏ dị ứng & lây nhiễm chéo (Ưu tiên #1) -->
                    <template x-if="modalEval && modalEval.showCrossContactWarning">
                        <div class="bsv-safety-banner-red p-3 small mb-3" role="alert">
                            <div class="fw-bold mb-1">
                                <i class="fa-solid fa-circle-xmark me-1" aria-hidden="true"></i>
                                Cảnh báo dị ứng / không dung nạp (<span x-text="modalEval.analysis.conflicting_allergens.map(c => allergenLabel(c)).join(', ')"></span>)
                            </div>
                            <p class="mb-0">
                                Quán ăn có thể dùng chung dụng cụ chế biến nên tùy biến "bỏ thành phần" <strong>không gỡ cảnh báo dị ứng</strong> — hãy hỏi trực tiếp người bán trước khi ăn.
                            </p>
                        </div>
                    </template>

                    <!-- Lưu ý theo tình trạng sức khỏe sau tùy biến -->
                    <template x-if="modalEval && modalEval.analysis.active_conditions.length > 0">
                        <div class="alert alert-warning small mb-3" role="alert">
                            <div class="fw-bold mb-1"><i class="fa-solid fa-heart-pulse me-1" aria-hidden="true"></i>Lưu ý theo tình trạng sức khỏe của bạn:</div>
                            <ul class="mb-0 ps-3">
                                <template x-for="cond in modalEval.analysis.active_conditions" :key="cond.code">
                                    <li x-text="cond.label"></li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    <!-- Bảng 6 chỉ số cập nhật real-time -->
                    <template x-if="modalEval">
                        <div class="bsv-modal-metrics-box p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small fw-semibold bsv-ink">Dinh dưỡng ước tính (<span class="bsv-tabular" x-text="modalQty"></span> phần)</span>
                                <span
                                    class="badge"
                                    :class="{
                                        'badge-nutri-safe': modalEval.badgeVariant === 'safe',
                                        'badge-nutri-warn': modalEval.badgeVariant === 'warn',
                                        'badge-nutri-danger': modalEval.badgeVariant === 'danger',
                                        'badge-nutri-neutral': modalEval.badgeVariant === 'neutral'
                                    }"
                                >
                                    <i
                                        class="fa-solid"
                                        :class="{
                                            'fa-circle-check': modalEval.badgeVariant === 'safe',
                                            'fa-triangle-exclamation': modalEval.badgeVariant === 'warn',
                                            'fa-circle-xmark': modalEval.badgeVariant === 'danger',
                                            'fa-shield-halved': modalEval.badgeVariant === 'neutral'
                                        }"
                                        aria-hidden="true"
                                    ></i>
                                    <span x-text="modalEval.badgeLabel + ' · ' + modalEval.subLabel"></span>
                                </span>
                            </div>
                            <div class="row g-2 small text-center bsv-tabular">
                                <div class="col-4 col-sm-2">
                                    <div class="bsv-modal-metric-tile p-2">
                                        <div class="bsv-muted-ink">Calo</div>
                                        <strong class="bsv-ink" x-text="modalEval.computed.totals.kcal"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="bsv-modal-metric-tile p-2">
                                        <div class="bsv-muted-ink">Đạm</div>
                                        <strong class="nutri-text-protein" x-text="modalEval.computed.totals.protein_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="bsv-modal-metric-tile p-2">
                                        <div class="bsv-muted-ink">Tinh bột</div>
                                        <strong class="nutri-text-carb" x-text="modalEval.computed.totals.carb_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="bsv-modal-metric-tile p-2">
                                        <div class="bsv-muted-ink">Chất béo</div>
                                        <strong class="nutri-text-fat" x-text="modalEval.computed.totals.fat_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="bsv-modal-metric-tile p-2">
                                        <div class="bsv-muted-ink">Đường</div>
                                        <strong class="nutri-text-sugar" x-text="modalEval.computed.totals.free_sugar_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="bsv-modal-metric-tile p-2">
                                        <div class="bsv-muted-ink">Natri</div>
                                        <strong class="nutri-text-sodium" x-text="modalEval.computed.totals.sodium_mg + 'mg'"></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Nhóm tùy biến loại trừ (is_exclusive = 1) -->
                    <template x-for="grp in modalModifierGroups.exclusiveGroups" :key="grp.group_code">
                        <div class="mb-3">
                            <div class="small fw-semibold bsv-accent-ink mb-2" x-text="grp.label + ' (chọn 1 mức)'"></div>
                            <div class="d-grid gap-2">
                                <template x-for="mod in grp.items" :key="mod.id">
                                    <label
                                        class="bsv-modifier-option d-flex justify-content-between align-items-center gap-2 p-2 px-3 min-touch"
                                        :class="{ 'is-selected': modalModifierIds.includes(mod.id) }"
                                    >
                                        <span class="d-flex flex-wrap align-items-center gap-2 small">
                                            <input type="checkbox" class="form-check-input mt-0" :checked="modalModifierIds.includes(mod.id)" @change="toggleModalModifier(mod)">
                                            <span x-text="mod.label_vi"></span>
                                            <span class="bsv-healthy-tip-pill" x-show="mod.is_healthy_tip" x-text="modifierTipLabel(mod)"></span>
                                        </span>
                                        <span class="small bsv-muted-ink bsv-tabular flex-shrink-0" x-text="(mod.delta_kcal >= 0 ? '+' : '') + mod.delta_kcal + ' kcal'"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Tùy biến độc lập -->
                    <template x-if="modalModifierGroups.independent.length > 0">
                        <div class="mb-3">
                            <div class="small fw-semibold bsv-accent-ink mb-2">Điều chỉnh khi gọi món</div>
                            <div class="d-grid gap-2">
                                <template x-for="mod in modalModifierGroups.independent" :key="mod.id">
                                    <label
                                        class="bsv-modifier-option d-flex justify-content-between align-items-center gap-2 p-2 px-3 min-touch"
                                        :class="{ 'is-selected': modalModifierIds.includes(mod.id) }"
                                    >
                                        <span class="d-flex flex-wrap align-items-center gap-2 small">
                                            <input type="checkbox" class="form-check-input mt-0" :checked="modalModifierIds.includes(mod.id)" @change="toggleModalModifier(mod)">
                                            <span x-text="mod.label_vi"></span>
                                            <span class="bsv-healthy-tip-pill" x-show="mod.is_healthy_tip" x-text="modifierTipLabel(mod)"></span>
                                        </span>
                                        <span class="small bsv-muted-ink bsv-tabular text-end flex-shrink-0">
                                            <span x-show="mod.delta_sodium_mg !== 0" x-text="(mod.delta_sodium_mg > 0 ? '+' : '') + mod.delta_sodium_mg + 'mg Na · '"></span>
                                            <span x-text="(mod.delta_kcal >= 0 ? '+' : '') + mod.delta_kcal + ' kcal'"></span>
                                        </span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="activeDish && (!activeDish.modifiers || activeDish.modifiers.length === 0)">
                        <p class="small bsv-muted-ink mb-3">Món này hiện dùng khẩu phần chuẩn (chưa có tùy biến riêng).</p>
                    </template>

                    <!-- Số lượng & Link chi tiết / Báo sai -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top">
                        <div class="d-flex align-items-center gap-2">
                            <span class="small bsv-muted-ink">Số lượng:</span>
                            <div class="btn-group btn-group-sm bsv-qty-control">
                                <button type="button" class="btn bsv-qty-btn min-touch px-3" @click="modalQty = Math.max(1, modalQty - 1)" aria-label="Giảm số lượng">−</button>
                                <span class="btn bsv-tray-qty-val disabled opacity-100 px-3 d-inline-flex align-items-center justify-content-center bsv-tabular" x-text="modalQty"></span>
                                <button type="button" class="btn bsv-qty-btn min-touch px-3" @click="modalQty = Math.min(5, modalQty + 1)" aria-label="Tăng số lượng">+</button>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-3 small">
                            <a :href="activeDish ? detailUrl(activeDish.slug) : '#'" class="bsv-footer-link">
                                Xem chi tiết &amp; nguồn →
                            </a>
                            <template x-if="modalReportUrl">
                                <a :href="modalReportUrl" target="_blank" rel="noopener noreferrer" class="bsv-footer-link-accent">
                                    <i class="fa-solid fa-flag me-1" aria-hidden="true"></i>Báo sai số / dị ứng
                                </a>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bsv-modal-footer">
                    <button type="button" class="btn btn-outline-secondary min-touch px-3" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-warning fw-semibold min-touch px-4" @click="addCustomizedToTray()">
                        <i class="fa-solid fa-utensils me-2" aria-hidden="true"></i>Thêm vào Khay sáng
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>
