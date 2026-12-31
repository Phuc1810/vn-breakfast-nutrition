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

$dishTypeCode = (string)($dish['dish_type'] ?? 'dry');
$dishTypeText = $dishTypeLabels[$dishTypeCode] ?? 'Món sáng';
$regionText   = $regionLabels[(string)($dish['region'] ?? 'nationwide')] ?? 'Toàn quốc';

$giCode = (string)($dish['gi_level'] ?? 'medium');
$giLabel = match ($giCode) {
    'low'   => 'GI Thấp',
    'high'  => 'GI Cao',
    default => 'GI Trung bình',
};
$giTextClass = match ($giCode) {
    'low'   => 'bsv-gi-text-low',
    'high'  => 'bsv-gi-text-high',
    default => 'bsv-gi-text-medium',
};
$giBadgeClass = match ($giCode) {
    'low'   => 'badge-nutri-safe',
    'high'  => 'badge-nutri-warn',
    default => 'badge-nutri-neutral',
};
$giNoteText = match ($giCode) {
    'low'   => 'Món có chỉ số đường huyết thấp — ít làm tăng đường máu đột ngột, thân thiện cho người cần kiểm soát đường huyết buổi sáng.',
    'high'  => 'Món có chỉ số đường huyết cao — năng lượng hấp thu nhanh, nên giữ khẩu phần vừa phải hoặc ưu tiên đạm và chất xơ đi kèm.',
    default => 'Món có chỉ số đường huyết trung bình — giải phóng năng lượng ổn định cho buổi sáng làm việc kéo dài.',
};

$imageSrc = (string)($dish['image_src'] ?? dishImageUrl(null));
$imagePathOnly = (string)(parse_url($imageSrc, PHP_URL_PATH) ?: $imageSrc);
$isCutoutPng = str_ends_with(strtolower($imagePathOnly), '.png');
$isMailto = str_starts_with($reportUrl, 'mailto:');

// SSR fallback cho sơ đồ Macro & 3 thanh ngưỡng trước khi Alpine khởi tạo
$baseKcal    = max(0.0, (float)($dish['kcal'] ?? 0));
$baseProtein = max(0.0, (float)($dish['protein_g'] ?? 0));
$baseCarb    = max(0.0, (float)($dish['carb_g'] ?? 0));
$baseFat     = max(0.0, (float)($dish['fat_g'] ?? 0));
$baseSugar   = max(0.0, (float)($dish['free_sugar_g'] ?? 0));
$baseSodium  = max(0, (int)($dish['sodium_mg'] ?? 0));

$macroTotalKcal = ($baseProtein * 4.0) + ($baseCarb * 4.0) + ($baseFat * 9.0);
$ssrHasEnergy   = $macroTotalKcal >= 15.0;
$ssrProteinPct  = $macroTotalKcal > 0 ? (int)round(($baseProtein * 4.0 / $macroTotalKcal) * 100) : 0;
$ssrCarbPct     = $macroTotalKcal > 0 ? (int)round(($baseCarb * 4.0 / $macroTotalKcal) * 100) : 0;
if ($ssrProteinPct + $ssrCarbPct > 100) {
    $ssrCarbPct = max(0, 100 - $ssrProteinPct);
}
$ssrFatPct = $macroTotalKcal > 0 ? max(0, 100 - $ssrProteinPct - $ssrCarbPct) : 0;

$defaultTargets = is_array($rulesConfig['default_targets'] ?? null) ? $rulesConfig['default_targets'] : [];
$defTargetKcal  = max(1, (int)($defaultTargets['target_kcal'] ?? 500));
$defMaxSugar    = max(1.0, (float)($defaultTargets['max_free_sugar_g'] ?? 10));
$defMaxSodium   = max(1, (int)($defaultTargets['max_sodium_mg'] ?? 600));

$dishAllergens = is_array($dish['allergens_json'] ?? null) ? $dish['allergens_json'] : [];
$weightUnit = $dishTypeCode === 'drink' ? 'ml' : 'g';
?>
<section
    class="py-4 py-lg-5"
    x-data="dishDetailPage(<?= e((string)$detailInitJson) ?>)"
    x-init="init()"
>
    <div class="container">
        <!-- TẦNG ĐẦU (12 CỘT): EDITORIAL MASTHEAD -->
        <header class="bsv-detail-masthead mb-4">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item">
                        <a href="<?= e(url('/')) ?>" class="bsv-footer-link">Trang chủ</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="<?= e(url('/menus')) ?>" class="bsv-footer-link">Từ điển món sáng</a>
                    </li>
                    <li class="breadcrumb-item active bsv-ink fw-medium" aria-current="page">
                        <?= e((string)$dish['name_vi']) ?>
                    </li>
                </ol>
            </nav>

            <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div>
                    <h1 class="bsv-detail-title mb-2"><?= e((string)$dish['name_vi']) ?></h1>
                    <div class="d-flex flex-wrap align-items-center gap-2 small bsv-muted-ink">
                        <span class="fw-semibold bsv-ink"><?= e($dishTypeText) ?></span>
                        <span class="bsv-accent-ink" aria-hidden="true">·</span>
                        <span><?= e($regionText) ?></span>
                        <span class="bsv-accent-ink" aria-hidden="true">·</span>
                        <span class="fw-semibold <?= e($giTextClass) ?>"><?= e($giLabel) ?></span>
                        <?php if (!empty($dish['name_en'])): ?>
                            <span class="bsv-accent-ink" aria-hidden="true">·</span>
                            <span><?= e((string)$dish['name_en']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Huy hiệu Trạng thái An toàn + Tóm tắt tiếng Việt tự nhiên -->
                <template x-if="evaluation">
                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                        <span
                            class="badge px-3 py-2"
                            :class="{
                                'badge-nutri-safe': evaluation.badgeVariant === 'safe',
                                'badge-nutri-warn': evaluation.badgeVariant === 'warn',
                                'badge-nutri-danger': evaluation.badgeVariant === 'danger',
                                'badge-nutri-neutral': evaluation.badgeVariant === 'neutral'
                            }"
                        >
                            <i
                                class="fa-solid"
                                :class="{
                                    'fa-circle-check': evaluation.badgeVariant === 'safe',
                                    'fa-triangle-exclamation': evaluation.badgeVariant === 'warn',
                                    'fa-circle-xmark': evaluation.badgeVariant === 'danger',
                                    'fa-shield-halved': evaluation.badgeVariant === 'neutral'
                                }"
                                aria-hidden="true"
                            ></i>
                            <span x-text="evaluation.badgeLabel"></span>
                        </span>
                        <span class="small bsv-muted-ink" x-text="evaluation.statusSummary"></span>
                    </div>
                </template>
            </div>
        </header>

        <!-- Toast phản hồi sau khi thêm vào Khay -->
        <template x-if="addedToast">
            <div class="alert alert-success py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="status">
                <div>
                    <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
                    <span x-text="addedToast"></span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-warning btn-sm fw-semibold min-touch px-3" data-bs-toggle="offcanvas" data-bs-target="#breakfastTrayOffcanvas">
                        Mở Khay sáng
                    </button>
                    <button type="button" class="btn-close btn-sm" @click="addedToast = ''" aria-label="Đóng"></button>
                </div>
            </div>
        </template>

        <!-- =============================================================== -->
        <!-- TẦNG 1 (5 : 7, ALIGN-ITEMS-STRETCH): 0px KHOẢNG TRỐNG THỪA      -->
        <!-- =============================================================== -->
        <div class="row g-4 align-items-stretch">
            <!-- CỘT TRÁI (5 CỘT): ẢNH STUDIO CO GIÃN + KHẨU PHẦN NEO ĐÁY -->
            <div class="col-lg-5 d-flex flex-column">
                <div class="bsv-detail-hero-card">
                    <div
                        class="dish-card-media bsv-detail-hero-stage<?= $isCutoutPng ? ' is-cutout-studio' : '' ?>"
                        data-dish-type="<?= e($dishTypeCode) ?>"
                    >
                        <img
                            src="<?= e($imageSrc) ?>"
                            alt="<?= e((string)$dish['name_vi']) ?>"
                            data-fallback-dish
                        >
                    </div>

                    <div class="bsv-detail-serving-band">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <span class="small fw-semibold bsv-ink">
                                <i class="fa-solid fa-weight-scale bsv-accent-ink me-1" aria-hidden="true"></i>
                                Khẩu phần tham chiếu
                            </span>
                            <span class="bsv-detail-weight-pill bsv-tabular">
                                <?= (int)$dish['serving_weight_g'] ?><?= e($weightUnit) ?>
                            </span>
                        </div>
                        <p class="small bsv-body-ink mb-0"><?= e((string)$dish['serving_desc']) ?></p>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI (7 CỘT): SƠ ĐỒ MACRO + 3 THANH NGƯỠNG + TÙY BIẾN + THÊM KHAY -->
            <div class="col-lg-7 d-flex flex-column">
                <div class="bsv-surface-card h-100 d-flex flex-column p-3 p-sm-4">
                    <div>
                        <!-- Banner Đỏ dị ứng & lây nhiễm chéo (Ưu tiên #1) -->
                        <template x-if="evaluation && evaluation.showCrossContactWarning">
                            <div class="bsv-safety-banner-red p-3 small mb-3" role="alert">
                                <div class="fw-bold mb-1">
                                    <i class="fa-solid fa-circle-xmark me-1" aria-hidden="true"></i>
                                    Cảnh báo dị ứng: <span x-text="evaluation.analysis.conflicting_allergens.map(c => allergenLabel(c)).join(', ')"></span>
                                </div>
                                <p class="mb-0 bsv-serving-caption">
                                    Quán ăn có thể dùng chung dụng cụ chế biến nên tùy biến "bỏ thành phần" <strong>không gỡ cảnh báo dị ứng</strong> — hãy hỏi trực tiếp người bán trước khi ăn.
                                </p>
                            </div>
                        </template>

                        <!-- Cảnh báo bệnh nền còn hiệu lực -->
                        <template x-if="evaluation && evaluation.analysis.active_conditions.length > 0">
                            <div class="alert alert-warning small mb-3" role="alert">
                                <div class="fw-bold mb-1">
                                    <i class="fa-solid fa-heart-pulse me-1" aria-hidden="true"></i>Lưu ý sức khỏe theo hồ sơ của bạn:
                                </div>
                                <ul class="mb-0 ps-3">
                                    <template x-for="cond in evaluation.analysis.active_conditions" :key="cond.code">
                                        <li x-text="cond.label"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <!-- Tiêu đề khối Dinh dưỡng & Tùy biến -->
                        <div class="mb-3">
                            <h2 class="h5 fw-semibold bsv-ink mb-1">Dinh dưỡng &amp; Tùy biến ngoài quán</h2>
                            <p class="small bsv-muted-ink mb-0 bsv-tabular">
                                <span x-text="hasCustomTargets ? 'Đối chiếu theo ngưỡng cá nhân của bạn' : 'Đối chiếu theo ngưỡng chuẩn 1 bữa sáng'">Đối chiếu theo ngưỡng chuẩn 1 bữa sáng</span>
                                (<span x-text="evaluation ? Math.round(evaluation.analysis.targets.target_kcal) : <?= $defTargetKcal ?>"><?= $defTargetKcal ?></span> kcal ·
                                ≤ <span x-text="evaluation ? evaluation.analysis.targets.max_free_sugar_g : <?= e(formatNumber($defMaxSugar)) ?>"><?= e(formatNumber($defMaxSugar)) ?></span>g đường ·
                                ≤ <span x-text="evaluation ? Math.round(evaluation.analysis.targets.max_sodium_mg) : <?= $defMaxSodium ?>"><?= $defMaxSodium ?></span>mg Natri)
                            </p>
                        </div>

                        <!-- BẢNG SƠ ĐỒ DINH DƯỠNG TRỰC QUAN -->
                        <div class="bsv-detail-chart-panel p-3 p-sm-4 mb-4">
                            <!-- Tầng 1 Sơ đồ: Tỷ trọng 3 Đa lượng (Macro) -->
                            <div class="mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <span class="small fw-semibold bsv-ink">Tỷ trọng 3 nhóm đa lượng (Macro)</span>
                                    <span
                                        class="bsv-serving-caption"
                                        x-text="evaluation && !evaluation.macroShares.hasEnergy ? 'Đồ uống năng lượng rất thấp' : 'Theo năng lượng thực tế (Atwater 4-4-9)'"
                                    ><?= $ssrHasEnergy ? 'Theo năng lượng thực tế (Atwater 4-4-9)' : 'Đồ uống năng lượng rất thấp' ?></span>
                                </div>

                                <div class="bsv-macro-stack-track mb-3" role="img" aria-label="Biểu đồ tỷ trọng Đạm, Tinh bột, Chất béo">
                                    <div
                                        class="bsv-macro-seg is-protein"
                                        :class="{ 'is-muted': evaluation && !evaluation.macroShares.hasEnergy }"
                                        :style="'width: ' + (evaluation ? (evaluation.macroShares.hasEnergy ? evaluation.macroShares.proteinPct : 33.3) : <?= $ssrHasEnergy ? $ssrProteinPct : 33.3 ?>) + '%'"
                                    ></div>
                                    <div
                                        class="bsv-macro-seg is-carb"
                                        :class="{ 'is-muted': evaluation && !evaluation.macroShares.hasEnergy }"
                                        :style="'width: ' + (evaluation ? (evaluation.macroShares.hasEnergy ? evaluation.macroShares.carbPct : 33.3) : <?= $ssrHasEnergy ? $ssrCarbPct : 33.3 ?>) + '%'"
                                    ></div>
                                    <div
                                        class="bsv-macro-seg is-fat"
                                        :class="{ 'is-muted': evaluation && !evaluation.macroShares.hasEnergy }"
                                        :style="'width: ' + (evaluation ? (evaluation.macroShares.hasEnergy ? evaluation.macroShares.fatPct : 33.4) : <?= $ssrHasEnergy ? $ssrFatPct : 33.4 ?>) + '%'"
                                    ></div>
                                </div>

                                <div class="row g-2">
                                    <div class="col-4">
                                        <div class="bsv-macro-chip">
                                            <div class="d-flex align-items-center gap-1 bsv-serving-caption mb-1">
                                                <span class="bsv-macro-swatch is-protein" aria-hidden="true"></span>
                                                <span>Đạm</span>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-baseline gap-1 bsv-tabular">
                                                <strong class="nutri-text-protein" x-text="(evaluation ? evaluation.computed.totals.protein_g : <?= e((string)$baseProtein) ?>) + 'g'"><?= e(formatNumber($baseProtein)) ?>g</strong>
                                                <span class="bsv-serving-caption" x-text="evaluation ? (evaluation.macroShares.hasEnergy ? evaluation.macroShares.proteinPct + '%' : '—') : '<?= $ssrHasEnergy ? $ssrProteinPct . '%' : '—' ?>'"><?= $ssrHasEnergy ? $ssrProteinPct . '%' : '—' ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bsv-macro-chip">
                                            <div class="d-flex align-items-center gap-1 bsv-serving-caption mb-1">
                                                <span class="bsv-macro-swatch is-carb" aria-hidden="true"></span>
                                                <span>Carb</span>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-baseline gap-1 bsv-tabular">
                                                <strong class="nutri-text-carb" x-text="(evaluation ? evaluation.computed.totals.carb_g : <?= e((string)$baseCarb) ?>) + 'g'"><?= e(formatNumber($baseCarb)) ?>g</strong>
                                                <span class="bsv-serving-caption" x-text="evaluation ? (evaluation.macroShares.hasEnergy ? evaluation.macroShares.carbPct + '%' : '—') : '<?= $ssrHasEnergy ? $ssrCarbPct . '%' : '—' ?>'"><?= $ssrHasEnergy ? $ssrCarbPct . '%' : '—' ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bsv-macro-chip">
                                            <div class="d-flex align-items-center gap-1 bsv-serving-caption mb-1">
                                                <span class="bsv-macro-swatch is-fat" aria-hidden="true"></span>
                                                <span>Chất béo</span>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-baseline gap-1 bsv-tabular">
                                                <strong class="nutri-text-fat" x-text="(evaluation ? evaluation.computed.totals.fat_g : <?= e((string)$baseFat) ?>) + 'g'"><?= e(formatNumber($baseFat)) ?>g</strong>
                                                <span class="bsv-serving-caption" x-text="evaluation ? (evaluation.macroShares.hasEnergy ? evaluation.macroShares.fatPct + '%' : '—') : '<?= $ssrHasEnergy ? $ssrFatPct . '%' : '—' ?>'"><?= $ssrHasEnergy ? $ssrFatPct . '%' : '—' ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-3">

                            <!-- Tầng 2 Sơ đồ: 3 Thanh Ngưỡng Bữa Sáng Real-time -->
                            <div class="d-grid gap-3">
                                <template x-if="evaluation">
                                    <div class="d-grid gap-3">
                                        <template x-for="bar in evaluation.thresholdBars" :key="bar.key">
                                            <div>
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small mb-1">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="fw-semibold bsv-ink" x-text="bar.label"></span>
                                                        <template x-if="bar.delta !== 0">
                                                            <span
                                                                class="bsv-delta-badge bsv-tabular"
                                                                :class="bar.delta < 0 ? 'is-better' : 'is-higher'"
                                                                x-text="(bar.delta > 0 ? '+' : '') + bar.delta + ' ' + bar.unit"
                                                            ></span>
                                                        </template>
                                                    </div>
                                                    <div class="bsv-tabular">
                                                        <strong
                                                            class="bsv-thresh-val"
                                                            :class="{
                                                                'is-safe': bar.level === 'safe',
                                                                'is-warn': bar.level === 'warn',
                                                                'is-danger': bar.level === 'danger'
                                                            }"
                                                            x-text="bar.current + ' ' + bar.unit"
                                                        ></strong>
                                                        <span class="bsv-muted-ink" x-text="' / ' + bar.target + ' ' + bar.unit"></span>
                                                    </div>
                                                </div>
                                                <div class="bsv-thresh-track">
                                                    <div
                                                        class="bsv-thresh-fill"
                                                        :class="{
                                                            'is-safe': bar.level === 'safe',
                                                            'is-warn': bar.level === 'warn',
                                                            'is-danger': bar.level === 'danger'
                                                        }"
                                                        :style="'width: ' + bar.barWidthPct + '%'"
                                                    ></div>
                                                    <div
                                                        class="bsv-thresh-marker"
                                                        title="Mốc 100% ngưỡng 1 bữa sáng"
                                                        :style="'left: ' + bar.thresholdMarkerPct + '%'"
                                                    ></div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <noscript>
                                    <div class="small bsv-tabular bsv-body-ink">
                                        Calo: <strong><?= e(formatNumber($baseKcal)) ?> / <?= $defTargetKcal ?> kcal</strong> ·
                                        Đường tự do: <strong><?= e(formatNumber($baseSugar)) ?> / <?= e(formatNumber($defMaxSugar)) ?>g</strong> ·
                                        Natri: <strong><?= $baseSodium ?> / <?= $defMaxSodium ?>mg</strong>
                                    </div>
                                </noscript>
                            </div>

                            <!-- Ước tính Natri sau "không húp nước dùng" (nếu có & chưa bật) -->
                            <template x-if="evaluation && evaluation.computed.estimated_sodium_without_broth !== null">
                                <div class="bsv-aged-panel px-3 py-2 mt-3 small bsv-body-ink">
                                    <i class="fa-solid fa-droplet-slash bsv-accent-ink me-1" aria-hidden="true"></i>
                                    Mẹo giảm muối: Nếu chọn <strong>"Không húp hết nước dùng"</strong>, lượng Natri ước tính giảm còn
                                    <strong class="bsv-ink bsv-tabular" x-text="evaluation.computed.estimated_sodium_without_broth + ' mg'"></strong>.
                                </div>
                            </template>
                        </div>

                        <!-- Nhóm tùy biến loại trừ (is_exclusive = 1) -->
                        <template x-if="modifierGroups.exclusiveGroups.length > 0 || modifierGroups.independent.length > 0">
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="small fw-semibold bsv-ink">Tùy biến khẩu vị ngoài quán</span>
                                    <template x-if="selectedModifierIds.length > 0">
                                        <button
                                            type="button"
                                            class="btn btn-link btn-sm p-0 bsv-footer-link-accent text-decoration-none"
                                            @click="resetModifiers()"
                                        >
                                            Đặt lại mặc định
                                        </button>
                                    </template>
                                </div>

                                <template x-for="grp in modifierGroups.exclusiveGroups" :key="grp.group_code">
                                    <div class="mb-3">
                                        <div class="bsv-serving-caption fw-semibold bsv-accent-ink mb-2" x-text="grp.label + ' (chọn tối đa 1)'"></div>
                                        <div class="d-grid gap-2">
                                            <template x-for="mod in grp.items" :key="mod.id">
                                                <label
                                                    class="bsv-modifier-option d-flex justify-content-between align-items-center gap-2 p-2 px-3 min-touch"
                                                    :class="{ 'is-selected': selectedModifierIds.includes(mod.id) }"
                                                >
                                                    <span class="d-flex flex-wrap align-items-center gap-2 small">
                                                        <input type="checkbox" class="form-check-input mt-0" :checked="selectedModifierIds.includes(mod.id)" @change="toggleModifier(mod)">
                                                        <span x-text="mod.label_vi"></span>
                                                        <span class="bsv-healthy-tip-pill" x-show="mod.is_healthy_tip">Mẹo tốt</span>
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

                                <template x-if="modifierGroups.independent.length > 0">
                                    <div class="d-grid gap-2">
                                        <template x-for="mod in modifierGroups.independent" :key="mod.id">
                                            <label
                                                class="bsv-modifier-option d-flex justify-content-between align-items-center gap-2 p-2 px-3 min-touch"
                                                :class="{ 'is-selected': selectedModifierIds.includes(mod.id) }"
                                            >
                                                <span class="d-flex flex-wrap align-items-center gap-2 small">
                                                    <input type="checkbox" class="form-check-input mt-0" :checked="selectedModifierIds.includes(mod.id)" @change="toggleModifier(mod)">
                                                    <span x-text="mod.label_vi"></span>
                                                    <span class="bsv-healthy-tip-pill" x-show="mod.is_healthy_tip">Mẹo tốt</span>
                                                </span>
                                                <span class="small bsv-muted-ink bsv-tabular text-end flex-shrink-0">
                                                    <span x-show="mod.delta_sodium_mg !== 0" x-text="(mod.delta_sodium_mg > 0 ? '+' : '') + mod.delta_sodium_mg + 'mg Na · '"></span>
                                                    <span x-text="(mod.delta_kcal >= 0 ? '+' : '') + mod.delta_kcal + ' kcal'"></span>
                                                </span>
                                            </label>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- Trạng thái gọn cho món 0 tùy biến (vd: Trà đá không đường) -->
                        <template x-if="modifierGroups.exclusiveGroups.length === 0 && modifierGroups.independent.length === 0">
                            <div class="bsv-detail-empty-mods px-3 py-2 small mb-3">
                                Món nguyên bản dùng khẩu phần chuẩn — bạn có thể chọn số lượng và thêm trực tiếp vào Khay sáng.
                            </div>
                        </template>
                    </div>

                    <!-- Thanh Số lượng nền kem & Nút Thêm vào Khay (neo sát đáy mt-auto) -->
                    <div class="mt-auto pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="small bsv-muted-ink">Số lượng:</span>
                            <div class="btn-group btn-group-sm bsv-qty-control">
                                <button type="button" class="btn bsv-qty-btn min-touch px-3" @click="qty = Math.max(1, qty - 1)" aria-label="Giảm số lượng">−</button>
                                <span class="btn bsv-tray-qty-val disabled opacity-100 px-3 d-inline-flex align-items-center justify-content-center bsv-tabular" x-text="qty">1</span>
                                <button type="button" class="btn bsv-qty-btn min-touch px-3" @click="qty = Math.min(5, qty + 1)" aria-label="Tăng số lượng">+</button>
                            </div>
                        </div>

                        <button type="button" class="btn btn-warning fw-semibold min-touch px-4 flex-grow-1 flex-sm-grow-0" @click="addToTray()">
                            <i class="fa-solid fa-utensils me-2" aria-hidden="true"></i>Thêm vào Khay sáng
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- TẦNG 2 (7 : 5, ALIGN-ITEMS-STRETCH): DẢI AN TOÀN & MINH BẠCH    -->
        <!-- =============================================================== -->
        <div class="row g-4 align-items-stretch mt-1">
            <!-- Ô TRÁI (7 CỘT): THÀNH PHẦN DỊ ỨNG & LÂY NHIỄM CHÉO -->
            <div class="col-lg-7 d-flex flex-column">
                <div class="bsv-detail-info-card p-3 p-sm-4 gap-3">
                    <div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h6 fw-semibold bsv-ink mb-0">
                                <i class="fa-solid fa-shield-virus bsv-accent-ink me-2" aria-hidden="true"></i>
                                Thành phần dị ứng &amp; không dung nạp
                            </h2>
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

                        <?php if ($dishAllergens !== []): ?>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php foreach ($dishAllergens as $code): ?>
                                    <?php
                                        $codeStr = (string)$code;
                                        $meta = allergenMeta($codeStr);
                                    ?>
                                    <span
                                        class="bsv-allergen-tag"
                                        :class="{ 'is-hit': isConflictingAllergen('<?= e($codeStr) ?>') }"
                                    >
                                        <?= e($meta['label'] ?? $codeStr) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="mb-3">
                                <span class="badge badge-nutri-safe py-2 px-3">
                                    Không chứa thành phần trong 11 nhóm dị ứng chuẩn
                                </span>
                            </div>
                        <?php endif; ?>

                        <p class="bsv-serving-caption mb-0">
                            <i class="fa-solid fa-triangle-exclamation bsv-gi-text-high me-1" aria-hidden="true"></i>
                            <strong>Lưu ý lây nhiễm chéo:</strong> Quán ăn có thể dùng chung dụng cụ chế biến, dầu chiên hoặc nồi nước dùng — hãy luôn hỏi trực tiếp người bán trước khi ăn nếu bạn có dị ứng thực phẩm.
                        </p>
                    </div>

                    <template x-if="!allergenDeclared">
                        <div class="bsv-parchment-panel px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                            <span class="bsv-muted-ink">
                                Bạn chưa khai báo dị ứng — nhãn Xanh (Phù hợp) đang tạm khóa để đảm bảo an toàn.
                            </span>
                            <a href="<?= e(url('/calculator')) ?>" class="bsv-footer-link-accent fw-semibold flex-shrink-0">
                                Khai báo ngay →
                            </a>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Ô PHẢI (5 CỘT): MINH BẠCH NGUỒN & CHỈ SỐ GI -->
            <div class="col-lg-5 d-flex flex-column">
                <div class="bsv-detail-info-card p-3 p-sm-4 gap-3">
                    <div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h6 fw-semibold bsv-ink mb-0">
                                <i class="fa-solid fa-book-open bsv-accent-ink me-2" aria-hidden="true"></i>
                                Minh bạch nguồn &amp; Chỉ số GI
                            </h2>
                            <span class="badge <?= e($giBadgeClass) ?>"><?= e($giLabel) ?></span>
                        </div>

                        <p class="bsv-gi-note-box px-3 py-2 small mb-3">
                            <?= e($giNoteText) ?>
                        </p>

                        <div class="small bsv-muted-ink">
                            <strong class="bsv-ink">Nguồn số liệu:</strong>
                            <?= e((string)$dish['source_ref']) ?>
                        </div>
                    </div>

                    <?php if ($reportUrl !== ''): ?>
                        <div class="pt-3 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="bsv-serving-caption">Phát hiện sai số khẩu phần?</span>
                            <a
                                href="<?= e($reportUrl) ?>"
                                <?= $isMailto ? '' : 'target="_blank" rel="noopener noreferrer"' ?>
                                class="btn btn-outline-secondary btn-sm min-touch d-inline-flex align-items-center px-3"
                            >
                                <i class="fa-solid fa-flag me-2" aria-hidden="true"></i>Báo sai số / dị ứng
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- TẦNG 3: MÓN SÁNG KHÁC CÙNG NHÓM (3 THẺ .bsv-dish-card ẢNH 3:2)  -->
        <!-- =============================================================== -->
        <?php if ($relatedDishes !== []): ?>
            <section class="mt-5 pt-4 border-top">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
                    <div>
                        <h2 class="bsv-section-heading mb-1">Món sáng khác cùng nhóm</h2>
                        <p class="small bsv-muted-ink mb-0">
                            Gợi ý đổi món cùng nhóm thực đơn để cân bằng bữa sáng hơn
                        </p>
                    </div>
                    <a href="<?= e(url('/menus')) ?>" class="bsv-footer-link-accent small fw-semibold">
                        Xem tất cả trong Từ điển →
                    </a>
                </div>

                <div class="row g-4 align-items-stretch">
                    <?php foreach ($relatedDishes as $rel): ?>
                        <?php
                            $relTypeCode = (string)($rel['dish_type'] ?? 'dry');
                            $relTypeText = $dishTypeLabels[$relTypeCode] ?? 'Món sáng';
                            $relRegion   = $regionLabels[(string)($rel['region'] ?? 'nationwide')] ?? 'Toàn quốc';
                            $relImgSrc   = (string)($rel['image_src'] ?? dishImageUrl(null));
                            $relUrl      = url('/menus/' . rawurlencode((string)$rel['slug']));
                            $relSodium   = (int)($rel['sodium_mg'] ?? 0);
                        ?>
                        <div class="col-md-4 d-flex flex-column">
                            <article class="bsv-dish-card h-100 d-flex flex-column">
                                <div class="dish-card-media" data-dish-type="<?= e($relTypeCode) ?>">
                                    <a href="<?= e($relUrl) ?>" aria-label="<?= e((string)$rel['name_vi']) ?>">
                                        <img
                                            src="<?= e($relImgSrc) ?>"
                                            alt="<?= e((string)$rel['name_vi']) ?>"
                                            loading="lazy"
                                            data-fallback-dish
                                        >
                                    </a>
                                </div>
                                <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between gap-3">
                                    <div>
                                        <div class="bsv-serving-caption mb-1">
                                            <?= e($relTypeText) ?> <span class="bsv-accent-ink mx-1" aria-hidden="true">·</span> <?= e($relRegion) ?>
                                        </div>
                                        <h3 class="h6 fw-semibold mb-0">
                                            <a href="<?= e($relUrl) ?>" class="bsv-dish-title-link">
                                                <?= e((string)$rel['name_vi']) ?>
                                            </a>
                                        </h3>
                                    </div>

                                    <div class="bsv-dish-metrics px-3 py-2">
                                        <div class="row g-2 text-center bsv-tabular">
                                            <div class="col-4">
                                                <div class="bsv-serving-caption">Calo</div>
                                                <strong class="small bsv-ink"><?= e(formatNumber((float)$rel['kcal'])) ?></strong>
                                            </div>
                                            <div class="col-4 border-start border-end">
                                                <div class="bsv-serving-caption">Đạm</div>
                                                <strong class="small nutri-text-protein"><?= e(formatNumber((float)$rel['protein_g'])) ?>g</strong>
                                            </div>
                                            <div class="col-4">
                                                <div class="bsv-serving-caption">Natri</div>
                                                <strong class="small <?= $relSodium > $defMaxSodium ? 'bsv-gi-text-high' : 'bsv-ink' ?>"><?= $relSodium ?>mg</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</section>
