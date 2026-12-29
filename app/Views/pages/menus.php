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
    'reportErrorBase' => $reportErrorBase,
    'menusBaseUrl'    => url('/menus'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<section
    class="py-4 py-lg-5"
    x-data="menusPage(<?= e((string)$menusInitJson) ?>)"
    x-init="init()"
>
    <div class="container">
        <!-- Header & Chú thích chuẩn -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
            <div>
                <span class="badge bg-warning text-dark mb-2">
                    <i class="fa-solid fa-book-open me-1" aria-hidden="true"></i>Đánh giá theo ngưỡng 1 bữa sáng
                </span>
                <h1 class="h2 fw-bold mb-1">
                    Từ Điển <span class="text-warning">Món Sáng Việt</span>
                </h1>
                <p class="text-secondary small mb-0">
                    Tìm kiếm không dấu, lọc theo bệnh nền/dị ứng 100% trên trình duyệt và tùy biến khẩu vị real-time.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('/calculator')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center px-3">
                    <i class="fa-solid fa-sliders me-2" aria-hidden="true"></i>
                    <span x-text="guestProfile.allergen_declared ? 'Cập nhật hồ sơ & dị ứng' : 'Thiết lập ngưỡng & dị ứng'">Thiết lập ngưỡng &amp; dị ứng</span>
                </a>
            </div>
        </div>

        <!-- Toast phản hồi sau khi thêm vào Khay (Quyết định #4) -->
        <template x-if="addedToast">
            <div class="alert alert-success py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
                <div>
                    <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
                    <span x-text="addedToast"></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-dark btn-sm" data-bs-toggle="offcanvas" data-bs-target="#breakfastTrayOffcanvas">
                        Mở Khay sáng
                    </button>
                    <button type="button" class="btn-close btn-sm" @click="addedToast = ''" aria-label="Đóng"></button>
                </div>
            </div>
        </template>

        <!-- Chip thông báo đang áp dụng Gợi ý nhanh 10s -->
        <template x-if="quickFilterApplied">
            <div class="alert alert-warning py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="status">
                <div>
                    <i class="fa-solid fa-wand-magic-sparkles me-1" aria-hidden="true"></i>
                    Đang áp dụng bộ lọc từ <strong>Gợi ý nhanh 10s</strong>: <span x-text="quickFilterSummary"></span>
                </div>
                <button type="button" class="btn btn-outline-dark btn-sm" @click="resetFilters()">Xóa lọc</button>
            </div>
        </template>

        <!-- THANH LỌC 2 TẦNG -->
        <div class="card bg-black bg-opacity-50 border-secondary mb-4">
            <div class="card-body p-3">
                <!-- Tầng 1: Search không dấu, Danh mục, Vùng miền, Loại món, Sắp xếp -->
                <div class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-dark border-secondary text-warning">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            </span>
                            <input
                                type="search"
                                class="form-control bg-dark text-light border-secondary min-touch"
                                placeholder="Tìm món không dấu (vd: pho bo, bun bo, dau nanh)..."
                                x-model="search"
                                aria-label="Tìm kiếm món sáng"
                            >
                        </div>
                    </div>

                    <div class="col-6 col-md-2">
                        <select class="form-select bg-dark text-light border-secondary min-touch small" x-model="category" aria-label="Lọc theo nhóm món">
                            <option value="all">Tất cả nhóm</option>
                            <option value="noodles">Bún / Phở / Mì</option>
                            <option value="bread-rice">Bánh mì / Xôi / Cháo</option>
                            <option value="drinks">Đồ uống sáng</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <select class="form-select bg-dark text-light border-secondary min-touch small" x-model="dishType" aria-label="Lọc món nước hay khô">
                            <option value="all">Mọi dạng món</option>
                            <option value="soup">Món nước</option>
                            <option value="dry">Món khô</option>
                            <option value="drink">Đồ uống</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <select class="form-select bg-dark text-light border-secondary min-touch small" x-model="sortBy" aria-label="Sắp xếp món">
                            <option value="fit">Độ phù hợp (Xanh → Đỏ)</option>
                            <option value="kcal_asc">Ít Calo nhất</option>
                            <option value="protein_desc">Giàu Đạm nhất</option>
                            <option value="sugar_asc">Ít Đường nhất</option>
                            <option value="sodium_asc">Ít Natri nhất</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <button
                            type="button"
                            class="btn btn-outline-warning w-100 min-touch small"
                            @click="showAdvancedFilters = !showAdvancedFilters"
                        >
                            <i class="fa-solid fa-filter me-1" aria-hidden="true"></i>
                            <span x-text="showAdvancedFilters ? 'Ẩn lọc nâng cao' : 'Lọc sức khỏe'">Lọc sức khỏe</span>
                        </button>
                    </div>
                </div>

                <!-- Tầng 2: Vùng miền, GI, Tags, Dị ứng & Bệnh nền -->
                <div class="mt-3 pt-3 border-top border-secondary" x-show="showAdvancedFilters" style="display: none;">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-secondary mb-1">Vùng miền</label>
                            <select class="form-select form-select-sm bg-dark text-light border-secondary min-touch" x-model="region">
                                <option value="all">3 miền</option>
                                <option value="north">Miền Bắc</option>
                                <option value="central">Miền Trung</option>
                                <option value="south">Miền Nam</option>
                                <option value="nationwide">Phổ biến toàn quốc</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-secondary mb-1">Chỉ số đường huyết (GI)</label>
                            <select class="form-select form-select-sm bg-dark text-light border-secondary min-touch" x-model="giLevel">
                                <option value="all">Mọi mức GI</option>
                                <option value="low">GI Thấp</option>
                                <option value="medium">GI Trung bình</option>
                                <option value="high">GI Cao</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small text-secondary mb-1">Nhãn dinh dưỡng nhanh</label>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm min-touch" :class="selectedTags.includes('high_protein') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'" @click="toggleTagFilter('high_protein')">Giàu đạm</button>
                                <button type="button" class="btn btn-sm min-touch" :class="selectedTags.includes('low_sugar') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'" @click="toggleTagFilter('low_sugar')">Ít đường</button>
                                <button type="button" class="btn btn-sm min-touch" :class="selectedTags.includes('stomach_friendly') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'" @click="toggleTagFilter('stomach_friendly')">Êm dạ dày</button>
                                <button type="button" class="btn btn-sm min-touch" :class="selectedTags.includes('light') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'" @click="toggleTagFilter('light')">Nhẹ bụng</button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex flex-wrap gap-3">
                            <label class="form-check form-switch small mb-0 d-flex align-items-center gap-2 min-touch" style="cursor: pointer;">
                                <input class="form-check-input mt-0" type="checkbox" x-model="onlySafeAllergens">
                                <span>Chỉ hiện món an toàn với dị ứng của tôi</span>
                            </label>
                            <label class="form-check form-switch small mb-0 d-flex align-items-center gap-2 min-touch" style="cursor: pointer;">
                                <input class="form-check-input mt-0" type="checkbox" x-model="hideRedConditions">
                                <span>Ẩn món Đỏ theo bệnh nền của tôi</span>
                            </label>
                        </div>
                        <button type="button" class="btn btn-link btn-sm text-warning text-decoration-none p-0" @click="resetFilters()">
                            <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>Đặt lại toàn bộ lọc
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Số lượng kết quả -->
        <div class="d-flex justify-content-between align-items-center small text-secondary mb-3">
            <span>Hiển thị <strong class="text-light" x-text="filteredEntries.length"><?= count($initialDishes) ?></strong> món sáng</span>
            <span>Đánh giá theo ngưỡng 1 bữa sáng</span>
        </div>

        <!-- Trạng thái không tìm thấy món -->
        <div class="text-center py-5 border border-secondary rounded bg-black bg-opacity-25" x-show="filteredEntries.length === 0" style="display: none;">
            <i class="fa-solid fa-magnifying-glass fa-2x text-secondary mb-3" aria-hidden="true"></i>
            <p class="mb-2">Không có món sáng nào khớp bộ lọc hiện tại.</p>
            <button type="button" class="btn btn-outline-warning btn-sm min-touch px-3" @click="resetFilters()">Xóa bộ lọc để xem tất cả món</button>
        </div>

        <!-- LƯỚI THẺ MÓN SÁNG (REACTIVE) -->
        <div class="row g-4" x-show="filteredEntries.length > 0">
            <template x-for="entry in filteredEntries" :key="entry.dish.id">
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 bg-black bg-opacity-25 border-secondary text-light overflow-hidden">
                        <div class="dish-card-media position-relative">
                            <a :href="detailUrl(entry.dish.slug)" :aria-label="'Xem chi tiết ' + entry.dish.name_vi">
                                <img
                                    :src="entry.dish.image_src"
                                    :alt="entry.dish.name_vi"
                                    loading="lazy"
                                    data-fallback-dish
                                >
                            </a>
                            <!-- Huy hiệu An toàn (luôn có icon + chữ) -->
                            <div class="position-absolute top-0 start-0 m-2">
                                <span
                                    class="badge px-2 py-1"
                                    :class="{
                                        'badge-nutri-safe': entry.safety_status === 'green',
                                        'badge-nutri-warn': entry.safety_status === 'yellow',
                                        'badge-nutri-danger': entry.safety_status === 'red'
                                    }"
                                >
                                    <i
                                        class="fa-solid"
                                        :class="{
                                            'fa-circle-check': entry.safety_status === 'green',
                                            'fa-triangle-exclamation': entry.safety_status === 'yellow',
                                            'fa-circle-xmark': entry.safety_status === 'red'
                                        }"
                                        aria-hidden="true"
                                    ></i>
                                    <span x-text="entry.badgeLabel"></span>
                                </span>
                            </div>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <h2 class="h5 fw-bold mb-0">
                                    <a :href="detailUrl(entry.dish.slug)" class="link-warning text-decoration-none" x-text="entry.dish.name_vi"></a>
                                </h2>
                                <span class="badge bg-secondary text-uppercase" x-text="entry.dish.dish_type"></span>
                            </div>

                            <div class="small mb-2" :class="{
                                'nutri-text-safe': entry.safety_status === 'green',
                                'nutri-text-warn': entry.safety_status === 'yellow',
                                'nutri-text-danger': entry.safety_status === 'red'
                            }" x-text="entry.subLabel"></div>

                            <p class="small text-secondary mb-2" x-text="entry.dish.serving_desc"></p>

                            <template x-if="entry.hasCaffeineTag">
                                <p class="small text-warning mb-2">
                                    <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>Nên dùng kèm món ăn nếu bạn đau dạ dày.
                                </p>
                            </template>

                            <div class="row g-2 small mt-auto pt-2 border-top border-secondary mb-3">
                                <div class="col-6">Calo: <strong x-text="entry.dish.kcal + ' kcal'"></strong></div>
                                <div class="col-6">Đạm: <strong class="nutri-text-protein" x-text="entry.dish.protein_g + ' g'"></strong></div>
                                <div class="col-6">Đường tự do: <strong class="nutri-text-sugar" x-text="entry.dish.free_sugar_g + ' g'"></strong></div>
                                <div class="col-6">Natri: <strong class="nutri-text-sodium" x-text="entry.dish.sodium_mg + ' mg'"></strong></div>
                            </div>

                            <div class="d-flex gap-2">
                                <button
                                    type="button"
                                    class="btn btn-warning btn-sm fw-semibold flex-grow-1 min-touch"
                                    @click="openCustomize(entry.dish)"
                                >
                                    <i class="fa-solid fa-sliders me-1" aria-hidden="true"></i>Tùy biến &amp; Thêm
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline-light btn-sm min-touch px-3"
                                    @click="addQuickToTray(entry.dish)"
                                    title="Thêm khẩu phần chuẩn vào Khay"
                                    aria-label="Thêm nhanh vào Khay"
                                >
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- SSR Fallback cho trình duyệt / bot không chạy JS -->
        <noscript>
            <div class="row g-4 mt-2">
                <?php foreach ($initialDishes as $dish): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 bg-black bg-opacity-25 border-secondary text-light p-3">
                            <h2 class="h5 fw-bold">
                                <a href="<?= e(url('/menus/' . rawurlencode((string)$dish['slug']))) ?>" class="link-warning text-decoration-none">
                                    <?= e((string)$dish['name_vi']) ?>
                                </a>
                            </h2>
                            <p class="small text-secondary"><?= e((string)$dish['serving_desc']) ?></p>
                            <div class="small">
                                <?= e(formatNumber((float)$dish['kcal'])) ?> kcal ·
                                Đạm <?= e(formatNumber((float)$dish['protein_g'])) ?>g ·
                                Đường <?= e(formatNumber((float)$dish['free_sugar_g'])) ?>g ·
                                Natri <?= e(formatNumber((int)$dish['sodium_mg'], 0)) ?>mg
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </noscript>
    </div>

    <!-- MODAL TÙY BIẾN REAL-TIME -->
    <div class="modal fade" id="dishCustomizeModal" tabindex="-1" aria-labelledby="dishCustomizeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content bg-dark text-light border-secondary">
                <div class="modal-header border-secondary">
                    <div>
                        <h5 class="modal-title text-warning fw-bold" id="dishCustomizeModalLabel" x-text="activeDish ? activeDish.name_vi : 'Tùy biến món ăn'"></h5>
                        <div class="small text-secondary" x-text="activeDish ? activeDish.serving_desc : ''"></div>
                    </div>
                    <button type="button" class="btn-close btn-close-white min-touch" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <div class="modal-body" x-show="activeDish && modalEval">
                    <!-- Cảnh báo Đỏ dị ứng & lây nhiễm chéo -->
                    <template x-if="modalEval && modalEval.showCrossContactWarning">
                        <div class="alert alert-danger small mb-3" role="alert">
                            <div class="fw-bold mb-1">
                                <i class="fa-solid fa-circle-xmark me-1" aria-hidden="true"></i>
                                Cảnh báo dị ứng / không dung nạp (<span x-text="modalEval.analysis.conflicting_allergens.map(c => allergenLabel(c)).join(', ')"></span>)
                            </div>
                            <p class="mb-0">
                                Quán ăn có thể dùng chung dụng cụ chế biến nên tùy biến "bỏ thành phần" <strong>không gỡ cảnh báo dị ứng</strong> — hãy hỏi trực tiếp người bán trước khi ăn.
                            </p>
                        </div>
                    </template>

                    <!-- Cảnh báo bệnh nền còn hiệu lực sau tùy biến -->
                    <template x-if="modalEval && modalEval.analysis.active_conditions.length > 0">
                        <div class="alert alert-warning small mb-3" role="alert">
                            <div class="fw-bold mb-1"><i class="fa-solid fa-heart-pulse me-1" aria-hidden="true"></i>Lưu ý bệnh nền còn hiệu lực:</div>
                            <ul class="mb-0 ps-3">
                                <template x-for="cond in modalEval.analysis.active_conditions" :key="cond.code">
                                    <li x-text="cond.label"></li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    <!-- Bảng 6 chỉ số cập nhật real-time -->
                    <template x-if="modalEval">
                        <div class="p-3 rounded bg-black bg-opacity-50 border border-secondary mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-warning">6 chỉ số sau tùy biến (×<span x-text="modalQty"></span>)</span>
                                <span
                                    class="badge px-2 py-1"
                                    :class="{
                                        'badge-nutri-safe': modalEval.safety_status === 'green',
                                        'badge-nutri-warn': modalEval.safety_status === 'yellow',
                                        'badge-nutri-danger': modalEval.safety_status === 'red'
                                    }"
                                    x-text="modalEval.badgeLabel + ' · ' + modalEval.subLabel"
                                ></span>
                            </div>
                            <div class="row g-2 small text-center">
                                <div class="col-4 col-sm-2">
                                    <div class="p-2 rounded bg-dark border border-secondary">
                                        <div class="text-secondary">Calo</div>
                                        <strong x-text="modalEval.computed.totals.kcal"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="p-2 rounded bg-dark border border-secondary">
                                        <div class="text-secondary">Đạm</div>
                                        <strong class="nutri-text-protein" x-text="modalEval.computed.totals.protein_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="p-2 rounded bg-dark border border-secondary">
                                        <div class="text-secondary">Carb</div>
                                        <strong class="nutri-text-carb" x-text="modalEval.computed.totals.carb_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="p-2 rounded bg-dark border border-secondary">
                                        <div class="text-secondary">Fat</div>
                                        <strong class="nutri-text-fat" x-text="modalEval.computed.totals.fat_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="p-2 rounded bg-dark border border-secondary">
                                        <div class="text-secondary">Đường</div>
                                        <strong class="nutri-text-sugar" x-text="modalEval.computed.totals.free_sugar_g + 'g'"></strong>
                                    </div>
                                </div>
                                <div class="col-4 col-sm-2">
                                    <div class="p-2 rounded bg-dark border border-secondary">
                                        <div class="text-secondary">Natri</div>
                                        <strong class="nutri-text-sodium" x-text="modalEval.computed.totals.sodium_mg + 'mg'"></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Nhóm tùy biến loại trừ (is_exclusive = 1) -->
                    <template x-for="grp in modalModifierGroups.exclusiveGroups" :key="grp.group_code">
                        <div class="mb-3">
                            <div class="small fw-semibold text-warning mb-2" x-text="grp.label + ' (chọn tối đa 1)'"></div>
                            <div class="d-grid gap-2">
                                <template x-for="mod in grp.items" :key="mod.id">
                                    <label
                                        class="d-flex justify-content-between align-items-center gap-2 p-2 rounded border min-touch"
                                        :class="modalModifierIds.includes(mod.id) ? 'border-warning bg-warning bg-opacity-10' : 'border-secondary bg-black bg-opacity-25'"
                                        style="cursor: pointer;"
                                    >
                                        <span class="d-flex align-items-center gap-2 small">
                                            <input type="checkbox" class="form-check-input mt-0" :checked="modalModifierIds.includes(mod.id)" @change="toggleModalModifier(mod)">
                                            <span x-text="mod.label_vi"></span>
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50" x-show="mod.is_healthy_tip">Mẹo tốt</span>
                                        </span>
                                        <span class="small text-secondary" x-text="(mod.delta_kcal >= 0 ? '+' : '') + mod.delta_kcal + ' kcal'"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Tùy biến độc lập -->
                    <template x-if="modalModifierGroups.independent.length > 0">
                        <div class="mb-3">
                            <div class="small fw-semibold text-warning mb-2">Tùy biến thêm / giảm khẩu vị</div>
                            <div class="d-grid gap-2">
                                <template x-for="mod in modalModifierGroups.independent" :key="mod.id">
                                    <label
                                        class="d-flex justify-content-between align-items-center gap-2 p-2 rounded border min-touch"
                                        :class="modalModifierIds.includes(mod.id) ? 'border-warning bg-warning bg-opacity-10' : 'border-secondary bg-black bg-opacity-25'"
                                        style="cursor: pointer;"
                                    >
                                        <span class="d-flex flex-wrap align-items-center gap-2 small">
                                            <input type="checkbox" class="form-check-input mt-0" :checked="modalModifierIds.includes(mod.id)" @change="toggleModalModifier(mod)">
                                            <span x-text="mod.label_vi"></span>
                                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50" x-show="mod.is_healthy_tip">Mẹo tốt</span>
                                        </span>
                                        <span class="small text-secondary text-end">
                                            <span x-show="mod.delta_sodium_mg !== 0" x-text="(mod.delta_sodium_mg > 0 ? '+' : '') + mod.delta_sodium_mg + 'mg Na '"></span>
                                            <span x-text="(mod.delta_kcal >= 0 ? '+' : '') + mod.delta_kcal + ' kcal'"></span>
                                        </span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="activeDish && (!activeDish.modifiers || activeDish.modifiers.length === 0)">
                        <p class="small text-secondary mb-3">Món này hiện dùng khẩu phần chuẩn (chưa có tùy biến riêng).</p>
                    </template>

                    <!-- Số lượng & Link chi tiết / Báo sai -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top border-secondary">
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-secondary">Số lượng:</span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary min-touch px-3" @click="modalQty = Math.max(1, modalQty - 1)">−</button>
                                <span class="btn btn-dark border-secondary disabled opacity-100 px-3 d-inline-flex align-items-center" x-text="modalQty"></span>
                                <button type="button" class="btn btn-outline-secondary min-touch px-3" @click="modalQty = Math.min(5, modalQty + 1)">+</button>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-3 small">
                            <a :href="activeDish ? detailUrl(activeDish.slug) : '#'" class="link-light text-decoration-none">
                                Xem chi tiết &amp; nguồn →
                            </a>
                            <template x-if="modalReportUrl">
                                <a :href="modalReportUrl" target="_blank" rel="noopener noreferrer" class="link-warning text-decoration-none">
                                    <i class="fa-solid fa-flag me-1" aria-hidden="true"></i>Báo sai số / dị ứng
                                </a>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-outline-secondary min-touch" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-warning fw-semibold min-touch px-4" @click="addCustomizedToTray()">
                        <i class="fa-solid fa-utensils me-2" aria-hidden="true"></i>Thêm vào Khay sáng
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>
