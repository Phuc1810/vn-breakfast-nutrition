<?php
declare(strict_types=1);
/**
 * @var array<string, mixed> $dish
 * @var array<int, array<string, mixed>> $relatedDishes
 * @var array<string, array{label: string, kind: string, note: string}> $allergens
 * @var array<string, mixed> $rulesConfig
 * @var string $reportUrl
 */
$detailInitJson = json_encode([
    'dish'          => $dish,
    'rulesConfig'   => $rulesConfig,
    'allergensMeta' => $allergens,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$giLabel = match ((string)($dish['gi_level'] ?? 'medium')) {
    'low'  => 'GI Thấp',
    'high' => 'GI Cao',
    default => 'GI Trung bình',
};
$regionLabel = match ((string)($dish['region'] ?? 'nationwide')) {
    'north'   => 'Miền Bắc',
    'central' => 'Miền Trung',
    'south'   => 'Miền Nam',
    default   => 'Phổ biến toàn quốc',
};
$isMailto = str_starts_with($reportUrl, 'mailto:');
?>
<section
    class="py-4 py-lg-5"
    x-data="dishDetailPage(<?= e((string)$detailInitJson) ?>)"
    x-init="init()"
>
    <div class="container">
        <!-- Breadcrumb SEO -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>" class="link-secondary text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="<?= e(url('/menus')) ?>" class="link-secondary text-decoration-none">Từ điển món sáng</a></li>
                <li class="breadcrumb-item active text-warning" aria-current="page"><?= e((string)$dish['name_vi']) ?></li>
            </ol>
        </nav>

        <!-- Toast phản hồi sau khi thêm vào Khay -->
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

        <div class="row g-4 align-items-start">
            <!-- CỘT TRÁI: ẢNH, KHẨU PHẦN, DỊ ỨNG & NGUỒN MINH BẠCH -->
            <div class="col-lg-5 d-grid gap-3">
                <div class="card bg-black bg-opacity-50 border-secondary overflow-hidden">
                    <div class="dish-card-media">
                        <img
                            src="<?= e((string)($dish['image_src'] ?? dishImageUrl(null))) ?>"
                            alt="<?= e((string)$dish['name_vi']) ?>"
                            data-fallback-dish
                        >
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge bg-secondary text-uppercase"><?= e((string)$dish['dish_type']) ?></span>
                            <span class="badge bg-dark border border-secondary text-light"><?= e($regionLabel) ?></span>
                            <span class="badge bg-dark border border-warning text-warning"><?= e($giLabel) ?></span>
                            <span class="badge bg-dark border border-secondary text-secondary">~<?= (int)$dish['prep_minutes'] ?> phút</span>
                        </div>
                        <h1 class="h3 fw-bold text-warning mb-1"><?= e((string)$dish['name_vi']) ?></h1>
                        <?php if (!empty($dish['name_en'])): ?>
                            <p class="small text-secondary mb-3"><?= e((string)$dish['name_en']) ?></p>
                        <?php endif; ?>

                        <div class="p-3 rounded bg-dark border border-secondary small mb-3">
                            <div class="fw-semibold text-light mb-1">
                                <i class="fa-solid fa-weight-scale text-warning me-1" aria-hidden="true"></i>Khẩu phần tham chiếu chuẩn (<?= (int)$dish['serving_weight_g'] ?>g)
                            </div>
                            <p class="text-secondary mb-0"><?= e((string)$dish['serving_desc']) ?></p>
                        </div>

                        <!-- Minh bạch dị ứng & trạng thái xác minh -->
                        <div class="p-3 rounded bg-dark border border-secondary small mb-3">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <strong class="text-light">
                                    <i class="fa-solid fa-shield-virus text-warning me-1" aria-hidden="true"></i>Thành phần dị ứng / không dung nạp
                                </strong>
                                <?php if (!empty($dish['allergen_verified'])): ?>
                                    <span class="badge badge-nutri-safe">
                                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>Đã xác minh
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-nutri-warn">
                                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>Chưa xác minh
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php $dishAllergens = is_array($dish['allergens_json'] ?? null) ? $dish['allergens_json'] : []; ?>
                            <?php if ($dishAllergens !== []): ?>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <?php foreach ($dishAllergens as $code): ?>
                                        <?php $meta = allergenMeta((string)$code); ?>
                                        <span class="badge bg-danger bg-opacity-25 text-light border border-danger border-opacity-50">
                                            <?= e($meta['label'] ?? (string)$code) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-secondary mb-2">Chưa ghi nhận chất gây dị ứng phổ biến trong khẩu phần gốc.</p>
                            <?php endif; ?>

                            <p class="text-secondary mb-0" style="font-size: 0.78rem;">
                                <i class="fa-solid fa-triangle-exclamation text-warning me-1" aria-hidden="true"></i>
                                Quán ăn có thể dùng chung dụng cụ chế biến — hãy hỏi trực tiếp người bán trước khi ăn nếu bạn có dị ứng thực phẩm.
                            </p>
                        </div>

                        <!-- Nguồn tham chiếu & Báo sai số nhanh -->
                        <div class="small text-secondary">
                            <div class="mb-2">
                                <strong class="text-light">Nguồn tham chiếu:</strong> <?= e((string)$dish['source_ref']) ?>
                            </div>
                            <?php if ($reportUrl !== ''): ?>
                                <a
                                    href="<?= e($reportUrl) ?>"
                                    <?= $isMailto ? '' : 'target="_blank" rel="noopener noreferrer"' ?>
                                    class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center"
                                >
                                    <i class="fa-solid fa-flag me-2" aria-hidden="true"></i>Báo sai số / dị ứng cho món này
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: 6 CHỈ SỐ LIVE, TÙY BIẾN TRỰC TIẾP & THÊM VÀO KHAY -->
            <div class="col-lg-7 d-grid gap-3">
                <div class="card bg-black bg-opacity-50 border-warning">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h2 class="h5 text-warning fw-bold mb-0">Bảng 6 Chỉ Số Dinh Dưỡng &amp; Tùy Biến Real-time</h2>
                                <div class="small text-secondary">Đánh giá theo ngưỡng 1 bữa sáng của bạn</div>
                            </div>
                            <template x-if="evaluation">
                                <span
                                    class="badge px-3 py-2"
                                    :class="{
                                        'badge-nutri-safe': evaluation.safety_status === 'green',
                                        'badge-nutri-warn': evaluation.safety_status === 'yellow',
                                        'badge-nutri-danger': evaluation.safety_status === 'red'
                                    }"
                                >
                                    <i
                                        class="fa-solid"
                                        :class="{
                                            'fa-circle-check': evaluation.safety_status === 'green',
                                            'fa-triangle-exclamation': evaluation.safety_status === 'yellow',
                                            'fa-circle-xmark': evaluation.safety_status === 'red'
                                        }"
                                        aria-hidden="true"
                                    ></i>
                                    <span x-text="evaluation.badgeLabel"></span>
                                </span>
                            </template>
                        </div>

                        <!-- Cảnh báo Đỏ dị ứng & lây nhiễm chéo -->
                        <template x-if="evaluation && evaluation.showCrossContactWarning">
                            <div class="alert alert-danger small mb-3" role="alert">
                                <div class="fw-bold mb-1">
                                    <i class="fa-solid fa-circle-xmark me-1" aria-hidden="true"></i>
                                    Cảnh báo dị ứng: <span x-text="evaluation.analysis.conflicting_allergens.map(c => allergenLabel(c)).join(', ')"></span>
                                </div>
                                <p class="mb-0">
                                    Quán ăn có thể dùng chung dụng cụ chế biến nên tùy biến "bỏ thành phần" <strong>không gỡ cảnh báo dị ứng</strong> — hãy hỏi trực tiếp người bán trước khi ăn.
                                </p>
                            </div>
                        </template>

                        <!-- Cảnh báo bệnh nền còn hiệu lực -->
                        <template x-if="evaluation && evaluation.analysis.active_conditions.length > 0">
                            <div class="alert alert-warning small mb-3" role="alert">
                                <div class="fw-bold mb-1"><i class="fa-solid fa-heart-pulse me-1" aria-hidden="true"></i>Lưu ý bệnh nền:</div>
                                <ul class="mb-0 ps-3">
                                    <template x-for="cond in evaluation.analysis.active_conditions" :key="cond.code">
                                        <li x-text="cond.label"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <!-- 6 chỉ số dinh dưỡng (SSR mặc định + Alpine cập nhật live) -->
                        <div class="row g-2 text-center mb-4">
                            <div class="col-4 col-sm-2">
                                <div class="p-2 rounded bg-dark border border-warning border-opacity-50">
                                    <div class="small text-secondary">Calo</div>
                                    <strong class="text-warning" x-text="evaluation ? evaluation.computed.totals.kcal : <?= e((string)$dish['kcal']) ?>"><?= e(formatNumber((float)$dish['kcal'])) ?></strong>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="p-2 rounded bg-dark border border-secondary">
                                    <div class="small text-secondary">Đạm</div>
                                    <strong class="nutri-text-protein" x-text="(evaluation ? evaluation.computed.totals.protein_g : <?= e((string)$dish['protein_g']) ?>) + 'g'"><?= e(formatNumber((float)$dish['protein_g'])) ?>g</strong>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="p-2 rounded bg-dark border border-secondary">
                                    <div class="small text-secondary">Carb</div>
                                    <strong class="nutri-text-carb" x-text="(evaluation ? evaluation.computed.totals.carb_g : <?= e((string)$dish['carb_g']) ?>) + 'g'"><?= e(formatNumber((float)$dish['carb_g'])) ?>g</strong>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="p-2 rounded bg-dark border border-secondary">
                                    <div class="small text-secondary">Fat</div>
                                    <strong class="nutri-text-fat" x-text="(evaluation ? evaluation.computed.totals.fat_g : <?= e((string)$dish['fat_g']) ?>) + 'g'"><?= e(formatNumber((float)$dish['fat_g'])) ?>g</strong>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="p-2 rounded bg-dark border border-secondary">
                                    <div class="small text-secondary">Đường</div>
                                    <strong class="nutri-text-sugar" x-text="(evaluation ? evaluation.computed.totals.free_sugar_g : <?= e((string)$dish['free_sugar_g']) ?>) + 'g'"><?= e(formatNumber((float)$dish['free_sugar_g'])) ?>g</strong>
                                </div>
                            </div>
                            <div class="col-4 col-sm-2">
                                <div class="p-2 rounded bg-dark border border-secondary">
                                    <div class="small text-secondary">Natri</div>
                                    <strong class="nutri-text-sodium" x-text="(evaluation ? evaluation.computed.totals.sodium_mg : <?= (int)$dish['sodium_mg'] ?>) + 'mg'"><?= (int)$dish['sodium_mg'] ?>mg</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Ước tính Natri sau "không húp nước dùng" (nếu có & chưa bật) -->
                        <template x-if="evaluation && evaluation.computed.estimated_sodium_without_broth !== null">
                            <div class="alert alert-secondary bg-dark border-secondary text-light small py-2 px-3 mb-3">
                                <i class="fa-solid fa-droplet-slash text-warning me-1" aria-hidden="true"></i>
                                Mẹo giảm muối: Nếu chọn <strong>"Không húp hết nước dùng"</strong>, lượng Natri ước tính giảm còn
                                <strong class="text-warning" x-text="evaluation.computed.estimated_sodium_without_broth + ' mg'"></strong>.
                            </div>
                        </template>

                        <!-- Nhóm tùy biến loại trừ (is_exclusive = 1) -->
                        <template x-for="grp in modifierGroups.exclusiveGroups" :key="grp.group_code">
                            <div class="mb-3">
                                <div class="small fw-semibold text-warning mb-2" x-text="grp.label + ' (chọn tối đa 1)'"></div>
                                <div class="d-grid gap-2">
                                    <template x-for="mod in grp.items" :key="mod.id">
                                        <label
                                            class="d-flex justify-content-between align-items-center gap-2 p-2 rounded border min-touch"
                                            :class="selectedModifierIds.includes(mod.id) ? 'border-warning bg-warning bg-opacity-10' : 'border-secondary bg-dark bg-opacity-50'"
                                            style="cursor: pointer;"
                                        >
                                            <span class="d-flex align-items-center gap-2 small">
                                                <input type="checkbox" class="form-check-input mt-0" :checked="selectedModifierIds.includes(mod.id)" @change="toggleModifier(mod)">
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
                        <template x-if="modifierGroups.independent.length > 0">
                            <div class="mb-3">
                                <div class="small fw-semibold text-warning mb-2">Tùy biến thêm / giảm khẩu vị</div>
                                <div class="d-grid gap-2">
                                    <template x-for="mod in modifierGroups.independent" :key="mod.id">
                                        <label
                                            class="d-flex justify-content-between align-items-center gap-2 p-2 rounded border min-touch"
                                            :class="selectedModifierIds.includes(mod.id) ? 'border-warning bg-warning bg-opacity-10' : 'border-secondary bg-dark bg-opacity-50'"
                                            style="cursor: pointer;"
                                        >
                                            <span class="d-flex flex-wrap align-items-center gap-2 small">
                                                <input type="checkbox" class="form-check-input mt-0" :checked="selectedModifierIds.includes(mod.id)" @change="toggleModifier(mod)">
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

                        <!-- Thanh Số lượng & Nút Thêm vào Khay -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-3 border-top border-secondary">
                            <div class="d-flex align-items-center gap-2">
                                <span class="small text-secondary">Số lượng:</span>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary min-touch px-3" @click="qty = Math.max(1, qty - 1)">−</button>
                                    <span class="btn btn-dark border-secondary disabled opacity-100 px-3 d-inline-flex align-items-center" x-text="qty">1</span>
                                    <button type="button" class="btn btn-outline-secondary min-touch px-3" @click="qty = Math.min(5, qty + 1)">+</button>
                                </div>
                            </div>

                            <button type="button" class="btn btn-warning fw-semibold min-touch px-4 flex-grow-1 flex-sm-grow-0" @click="addToTray()">
                                <i class="fa-solid fa-utensils me-2" aria-hidden="true"></i>Thêm vào Khay sáng
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MÓN CÙNG NHÓM (LIÊN KẾT NỘI BỘ SEO) -->
        <?php if ($relatedDishes !== []): ?>
            <div class="mt-5 pt-4 border-top border-secondary">
                <h2 class="h5 fw-bold text-warning mb-3">Món sáng khác cùng nhóm</h2>
                <div class="row g-3">
                    <?php foreach ($relatedDishes as $rel): ?>
                        <div class="col-md-4">
                            <a href="<?= e(url('/menus/' . rawurlencode((string)$rel['slug']))) ?>" class="card h-100 bg-black bg-opacity-25 border-secondary text-light text-decoration-none p-3">
                                <div class="fw-bold text-warning mb-1"><?= e((string)$rel['name_vi']) ?></div>
                                <div class="small text-secondary">
                                    <?= e(formatNumber((float)$rel['kcal'])) ?> kcal ·
                                    Đạm <?= e(formatNumber((float)$rel['protein_g'])) ?>g ·
                                    Natri <?= (int)$rel['sodium_mg'] ?>mg
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
