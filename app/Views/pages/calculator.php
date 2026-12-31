<?php
declare(strict_types=1);
/**
 * Trang Tính Ngưỡng Bữa Sáng Cá Nhân (G1 — /calculator)
 * Warm Parchment ("Tạp Chí Dinh Dưỡng Sáng Ấm") + Xác nhận tích cực 1 chạm (Phương án A)
 *
 * @var array<string, array{label: string, kind: string, note: string}> $allergens
 * @var array<string, string> $conditions
 * @var array<string, mixed> $rulesConfig
 */
$hasMenus = isPageEnabled('menus');
$rulesJson = json_encode($rulesConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<section
    class="py-4 py-lg-5"
    x-data="calculatorPage(<?= e((string)$rulesJson) ?>)"
    x-init="init()"
>
    <div class="container">
        <!-- Đầu trang & Trạng thái hồ sơ -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
            <div>
                <h1 class="bsv-section-heading mb-1">
                    Tính ngưỡng <em>bữa sáng cá nhân</em>
                </h1>
                <p class="bsv-body-ink small mb-0">
                    Xác định ngưỡng 6 chỉ số cho 1 bữa sáng (Calo, Đạm, Tinh bột, Chất béo, Đường tự do, Natri) dựa trên thể trạng, mục tiêu, bệnh nền nhẹ và 11 nhóm dị ứng.
                </p>
            </div>
            <div class="flex-shrink-0">
                <span
                    class="badge small"
                    :class="hasSavedProfile ? 'badge-nutri-safe' : 'badge-nutri-warn'"
                >
                    <i class="fa-solid" :class="hasSavedProfile ? 'fa-circle-check' : 'fa-circle-info'" aria-hidden="true"></i>
                    <span x-text="hasSavedProfile ? 'Đang dùng hồ sơ đã lưu' : 'Thông số mẫu — chỉnh theo cơ thể bạn'">Thông số mẫu — chỉnh theo cơ thể bạn</span>
                </span>
            </div>
        </div>

        <!-- Dải quy định phạm vi gọn 1 dòng (thay thế Card sàng lọc nặng nề cũ) -->
        <div class="bsv-scope-strip px-3 py-2 mb-4 small d-flex align-items-start gap-2" role="note">
            <i class="fa-solid fa-shield-halved bsv-accent-ink mt-1 flex-shrink-0" aria-hidden="true"></i>
            <span>
                <strong class="bsv-ink">Phạm vi áp dụng:</strong> Dành cho người trưởng thành từ <strong>18 tuổi trở lên</strong>, tính toán <strong>100% cục bộ trên trình duyệt</strong> (không gửi lên máy chủ). Không áp dụng cho phụ nữ mang thai/cho con bú, bệnh thận, bệnh lý nặng hoặc rối loạn ăn uống.
            </span>
        </div>

        <div class="row g-4 align-items-start">
            <!-- CỘT TRÁI: 3 KHỐI FORM GỌN CHUẨN OPERATE 30s -->
            <div class="col-lg-7 d-grid gap-4">

                <!-- 1. Thông số cơ thể & Mục tiêu (Đẩy lên vị trí số 1) -->
                <div class="bsv-surface-card p-3 p-sm-4">
                    <h2 class="h6 bsv-ink fw-semibold mb-3 d-flex align-items-center gap-2">
                        <i class="fa-solid fa-sliders bsv-accent-ink" aria-hidden="true"></i>
                        <span>1. Thông số cơ thể &amp; Mục tiêu bữa sáng</span>
                    </h2>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold bsv-ink">Giới tính</label>
                            <div class="btn-group bsv-seg-group w-100" role="group" aria-label="Chọn giới tính">
                                <button
                                    type="button"
                                    class="btn min-touch"
                                    :class="gender === 'male' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="gender = 'male'; markEdited()"
                                >
                                    <i class="fa-solid fa-mars me-1" aria-hidden="true"></i>Nam
                                </button>
                                <button
                                    type="button"
                                    class="btn min-touch"
                                    :class="gender === 'female' ? 'btn-warning' : 'bsv-chip-btn'"
                                    @click="gender = 'female'; markEdited()"
                                >
                                    <i class="fa-solid fa-venus me-1" aria-hidden="true"></i>Nữ
                                </button>
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <label for="calcBirthDate" class="form-label small fw-semibold bsv-ink">Ngày sinh (từ 18 tuổi)</label>
                            <input
                                id="calcBirthDate"
                                type="date"
                                class="form-control min-touch bsv-tabular"
                                x-model="birth_date"
                                @input="markEdited()"
                            >
                        </div>

                        <div class="col-sm-6">
                            <label for="calcHeight" class="form-label small fw-semibold bsv-ink">Chiều cao (cm: 100 – 230)</label>
                            <input
                                id="calcHeight"
                                type="number"
                                min="100"
                                max="230"
                                step="1"
                                class="form-control min-touch bsv-tabular"
                                x-model.number="height_cm"
                                @input="markEdited()"
                            >
                        </div>

                        <div class="col-sm-6">
                            <label for="calcWeight" class="form-label small fw-semibold bsv-ink">Cân nặng (kg: 30 – 200)</label>
                            <input
                                id="calcWeight"
                                type="number"
                                min="30"
                                max="200"
                                step="0.5"
                                class="form-control min-touch bsv-tabular"
                                x-model.number="weight_kg"
                                @input="markEdited()"
                            >
                        </div>

                        <div class="col-12">
                            <label for="calcActivity" class="form-label small fw-semibold bsv-ink">Mức độ vận động hằng ngày</label>
                            <select
                                id="calcActivity"
                                class="form-select min-touch"
                                x-model="activity_level"
                                @change="markEdited()"
                            >
                                <option value="sedentary">Ít vận động (×1.2) — Ngồi văn phòng, ít tập thể dục</option>
                                <option value="light">Vận động nhẹ (×1.375) — Đi bộ / tập nhẹ 1–3 buổi/tuần</option>
                                <option value="moderate">Vận động trung bình (×1.55) — Tập thể thao 3–5 buổi/tuần</option>
                                <option value="active">Năng động (×1.725) — Tập cường độ cao hoặc lao động thể lực</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold bsv-ink">Mục tiêu dinh dưỡng</label>
                            <div class="row g-2">
                                <div class="col-sm-4">
                                    <button
                                        type="button"
                                        class="btn w-100 min-touch small"
                                        :disabled="isUnderweight"
                                        :class="(!isUnderweight && goal === 'lose_weight') ? 'btn-warning' : 'bsv-chip-btn'"
                                        @click="if (!isUnderweight) { goal = 'lose_weight'; markEdited(); }"
                                    >
                                        <i class="fa-solid fa-feather me-1" aria-hidden="true"></i>Giảm cân (25%)
                                    </button>
                                </div>
                                <div class="col-sm-4">
                                    <button
                                        type="button"
                                        class="btn w-100 min-touch small"
                                        :class="(goal === 'maintain' || (isUnderweight && goal === 'lose_weight')) ? 'btn-warning' : 'bsv-chip-btn'"
                                        @click="goal = 'maintain'; markEdited()"
                                    >
                                        <i class="fa-solid fa-scale-balanced me-1" aria-hidden="true"></i>Giữ dáng (27%)
                                    </button>
                                </div>
                                <div class="col-sm-4">
                                    <button
                                        type="button"
                                        class="btn w-100 min-touch small"
                                        :class="goal === 'gain_muscle' ? 'btn-warning' : 'bsv-chip-btn'"
                                        @click="goal = 'gain_muscle'; markEdited()"
                                    >
                                        <i class="fa-solid fa-dumbbell me-1" aria-hidden="true"></i>Tăng cơ (30%)
                                    </button>
                                </div>
                            </div>

                            <template x-if="isUnderweight">
                                <div class="alert alert-warning py-2 px-3 small mt-2 mb-0" role="status">
                                    <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                                    BMI của bạn là <strong class="bsv-tabular" x-text="result.bmi"></strong> (&lt; 18.5 — thiếu cân). Hệ thống tự khóa mục tiêu <strong>Giảm cân</strong> và chuyển sang <strong>Giữ dáng</strong> để bảo vệ sức khỏe.
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 2. Nhóm bệnh nền nhẹ -->
                <div class="bsv-surface-card p-3 p-sm-4">
                    <h2 class="h6 bsv-ink fw-semibold mb-1 d-flex align-items-center gap-2">
                        <i class="fa-solid fa-heart-pulse bsv-accent-ink" aria-hidden="true"></i>
                        <span>2. Tình trạng sức khỏe / Bệnh nền nhẹ (tùy chọn)</span>
                    </h2>
                    <p class="bsv-serving-caption mb-3">
                        Hỗ trợ 3 nhóm dưới đây (<strong>mỡ máu và gout hiện chưa hỗ trợ</strong> do thiếu dữ liệu chuẩn hóa chất béo bão hòa và purin trong món sáng ngoài quán).
                    </p>
                    <div class="d-grid gap-2">
                        <?php foreach ($conditions as $condCode => $condLabel): ?>
                            <?php
                                $condHint = match ($condCode) {
                                    'stomach'      => 'Cảnh báo Đỏ món cay, chua, chiên ngập dầu và cà phê khi bụng rỗng',
                                    'prediabetes'  => 'Siết trần Đường tự do còn 6g/bữa sáng & lưu ý món có chỉ số GI cao',
                                    'hypertension' => 'Siết trần Natri còn 500mg/bữa sáng & lưu ý món chứa mắm đậm/dưa muối',
                                    default        => '',
                                };
                            ?>
                            <label
                                class="bsv-option-tile d-flex align-items-start gap-2 p-3 min-touch"
                                :class="conditions.includes(<?= e(json_encode($condCode)) ?>) ? 'is-selected-accent' : ''"
                            >
                                <input
                                    type="checkbox"
                                    class="form-check-input mt-1 flex-shrink-0"
                                    :checked="conditions.includes(<?= e(json_encode($condCode)) ?>)"
                                    @change="toggleCondition(<?= e(json_encode($condCode)) ?>)"
                                >
                                <span class="small">
                                    <strong class="bsv-ink"><?= e($condLabel) ?></strong>
                                    <?php if ($condHint !== ''): ?>
                                        <span class="d-block bsv-serving-caption"><?= e($condHint) ?></span>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 3. 11 mã Dị ứng & Không dung nạp chuẩn (10 Chip thực phẩm + 1 tùy chọn phụ Chất khác) -->
                <?php
                    $shortAllergenLabels = [
                        'fish'                 => 'Cá & nước mắm',
                        'crustacean_shellfish' => 'Tôm / cua / ghẹ',
                        'mollusk'              => 'Nghêu / sò / ốc / mực',
                        'peanut'               => 'Đậu phộng (lạc)',
                        'tree_nut'             => 'Hạt cây',
                        'egg'                  => 'Trứng',
                        'dairy_lactose'        => 'Sữa / Lactose',
                        'gluten'               => 'Lúa mì / Gluten',
                        'soy'                  => 'Đậu nành',
                        'sesame'               => 'Mè (vừng)',
                    ];
                    $specificAllergens = [];
                    foreach ($allergens as $aCode => $aMeta) {
                        if ($aCode !== 'other') {
                            $specificAllergens[$aCode] = $aMeta;
                        }
                    }
                    $hasOtherConfig = isset($allergens['other']);
                ?>
                <div
                    id="allergenSection"
                    class="bsv-surface-card p-3 p-sm-4"
                    :class="{ 'is-error': allergenError !== '' }"
                >
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                        <h2 class="h6 bsv-ink fw-semibold mb-0 d-flex flex-wrap align-items-center gap-2">
                            <i class="fa-solid fa-shield-virus bsv-accent-ink" aria-hidden="true"></i>
                            <span>3. Dị ứng &amp; Không dung nạp thực phẩm</span>
                            <span class="bsv-dish-type-pill bsv-accent-ink">Bắt buộc</span>
                        </h2>
                        <span
                            class="bsv-serving-caption bsv-tabular"
                            x-show="allergies.length > 0"
                            x-text="'Đã chọn ' + allergies.length + ' nhóm'"
                        ></span>
                    </div>
                    <p class="bsv-serving-caption mb-3">
                        Chọn các nhóm thực phẩm bạn cần tránh <em>hoặc</em> tick <strong>"Tôi không có"</strong> để hệ thống kiểm tra độ an toàn chính xác cho từng món.
                    </p>

                    <template x-if="allergenError">
                        <div class="bsv-safety-banner-red px-3 py-2 small fw-semibold mb-3" role="alert">
                            <i class="fa-solid fa-circle-exclamation me-1" aria-hidden="true"></i>
                            <span x-text="allergenError"></span>
                        </div>
                    </template>

                    <!-- Tùy chọn tường minh: Tôi không có (khi chọn sẽ tự thu gọn mượt danh sách) -->
                    <div
                        class="bsv-option-tile d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 min-touch"
                        :class="noAllergyChecked ? 'is-selected-safe' : 'mb-3'"
                    >
                        <label class="d-flex align-items-center gap-2 mb-0 flex-grow-1" style="cursor: pointer;">
                            <input
                                type="checkbox"
                                class="form-check-input mt-0 flex-shrink-0"
                                :checked="noAllergyChecked"
                                @change="toggleNoAllergy()"
                            >
                            <span class="small fw-semibold bsv-ink">
                                Tôi không có dị ứng / không dung nạp thực phẩm nào
                            </span>
                        </label>
                        <button
                            type="button"
                            class="btn btn-link btn-sm p-0 bsv-footer-link-accent min-touch d-inline-flex align-items-center"
                            x-show="noAllergyChecked"
                            @click="toggleNoAllergy()"
                        >
                            Chọn chất cần tránh
                        </button>
                    </div>

                    <!-- 10 Chip thực phẩm cụ thể + 1 dòng phụ 'Chất khác' (tự thu gọn mượt khi noAllergyChecked === true) -->
                    <div class="bsv-sim-collapse" :class="{ 'is-open': !noAllergyChecked }">
                        <div class="bsv-sim-collapse-inner">
                            <div class="d-flex flex-wrap align-items-center gap-3 bsv-serving-caption mb-2">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="bsv-allergen-dot is-allergy" aria-hidden="true"></span>Dị ứng
                                </span>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="bsv-allergen-dot is-intolerance" aria-hidden="true"></span>Không dung nạp
                                </span>
                            </div>

                            <div class="bsv-allergen-chip-grid" role="group" aria-label="Chọn các nhóm dị ứng hoặc không dung nạp thực phẩm">
                                <?php foreach ($specificAllergens as $code => $meta): ?>
                                    <?php
                                        $kind = (string)($meta['kind'] ?? 'allergy');
                                        $dotClass = $kind === 'intolerance' ? 'is-intolerance' : 'is-allergy';
                                        $shortLabel = $shortAllergenLabels[$code] ?? (string)$meta['label'];
                                        $jsCode = json_encode($code);
                                    ?>
                                    <button
                                        type="button"
                                        class="bsv-allergen-chip min-touch"
                                        :class="allergies.includes(<?= e((string)$jsCode) ?>) ? 'is-selected' : ''"
                                        :aria-pressed="allergies.includes(<?= e((string)$jsCode) ?>)"
                                        title="<?= e((string)$meta['label'] . ' — ' . (string)$meta['note']) ?>"
                                        @click="toggleAllergen(<?= e((string)$jsCode) ?>)"
                                    >
                                        <span
                                            class="bsv-allergen-dot <?= e($dotClass) ?>"
                                            x-show="!allergies.includes(<?= e((string)$jsCode) ?>)"
                                            aria-hidden="true"
                                        ></span>
                                        <i
                                            class="fa-solid fa-check"
                                            x-show="allergies.includes(<?= e((string)$jsCode) ?>)"
                                            aria-hidden="true"
                                        ></i>
                                        <span><?= e($shortLabel) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>

                            <!-- Khung tóm tắt động: chỉ hiện ví dụ món cho 10 nhóm thực phẩm cụ thể đang chọn -->
                            <div
                                class="bsv-allergen-summary p-3 mt-3"
                                x-show="allergies.some(c => c !== 'other')"
                                style="display: none;"
                            >
                                <div class="bsv-metric-label mb-2">Lưu ý món thường chứa các nhóm bạn đã chọn:</div>
                                <?php foreach ($specificAllergens as $code => $meta): ?>
                                    <?php
                                        $kind = (string)($meta['kind'] ?? 'allergy');
                                        $kindLabel = $kind === 'intolerance' ? 'Không dung nạp' : 'Dị ứng';
                                        $kindTagClass = $kind === 'intolerance' ? 'is-intolerance' : 'is-allergy';
                                        $jsCode = json_encode($code);
                                    ?>
                                    <div
                                        class="bsv-allergen-summary-row d-flex align-items-start justify-content-between gap-2"
                                        x-show="allergies.includes(<?= e((string)$jsCode) ?>)"
                                    >
                                        <div class="small">
                                            <span class="d-inline-flex flex-wrap align-items-center gap-1">
                                                <strong class="bsv-ink"><?= e((string)$meta['label']) ?></strong>
                                                <span class="bsv-kind-tag <?= e($kindTagClass) ?>"><?= e($kindLabel) ?></span>
                                            </span>
                                            <span class="d-block bsv-serving-caption"><?= e((string)$meta['note']) ?></span>
                                        </div>
                                        <button
                                            type="button"
                                            class="btn btn-link btn-sm p-0 bsv-muted-ink min-touch d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                            @click="toggleAllergen(<?= e((string)$jsCode) ?>)"
                                            aria-label="Bỏ chọn <?= e((string)$meta['label']) ?>"
                                            title="Bỏ chọn"
                                        >
                                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Tùy chọn phụ 1 dòng nhẹ cho mã 'other' (giữ đủ 11 mã SPEC §2 #7, không lặp thông báo) -->
                            <?php if ($hasOtherConfig): ?>
                                <div class="mt-3 pt-3 bsv-divider-top">
                                    <label
                                        class="bsv-option-tile d-flex align-items-center gap-2 px-3 py-2 min-touch"
                                        :class="hasOtherAllergen ? 'is-selected-warn' : ''"
                                    >
                                        <input
                                            type="checkbox"
                                            class="form-check-input mt-0 flex-shrink-0"
                                            :checked="hasOtherAllergen"
                                            @change="toggleAllergen('other')"
                                        >
                                        <span class="small bsv-ink">
                                            Tôi có dị ứng hoặc cần kiêng chất khác ngoài 10 nhóm trên
                                        </span>
                                    </label>

                                    <template x-if="hasOtherAllergen">
                                        <div class="alert alert-warning py-2 px-3 small mt-2 mb-0" role="status">
                                            <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                                            Hệ thống chưa tự nhận diện chất ngoài danh sách nên sẽ không hiển thị huy hiệu Xanh và luôn nhắc bạn hỏi trực tiếp người bán trước khi ăn.
                                        </div>
                                    </template>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: KẾT QUẢ 6 CHỈ SỐ REAL-TIME & XÁC NHẬN TÍCH CỰC 1 CHẠM (STICKY DESKTOP) -->
            <div class="col-lg-5">
                <div class="bsv-calc-sticky">
                    <div class="bsv-surface-card p-3 p-sm-4">
                        <h2 class="h5 bsv-ink fw-semibold mb-3 d-flex align-items-center gap-2">
                            <i class="fa-solid fa-chart-pie bsv-accent-ink" aria-hidden="true"></i>
                            <span>Ngưỡng 1 bữa sáng của bạn</span>
                        </h2>

                        <!-- Chặn tính toán nếu không đủ điều kiện sàng lọc / sai khoảng -->
                        <template x-if="!result.eligible">
                            <div class="bsv-safety-banner-red p-3 small mb-3" role="alert">
                                <div class="fw-semibold mb-1">
                                    <i class="fa-solid fa-ban me-1" aria-hidden="true"></i>
                                    <span x-text="isHardExcluded ? 'Ngoài phạm vi áp dụng an toàn của hệ thống' : 'Vui lòng kiểm tra lại thông số nhập'"></span>
                                </div>
                                <ul class="mb-0 ps-3">
                                    <template x-for="(msg, idx) in rejectMessages" :key="idx">
                                        <li x-text="msg"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <!-- Kết quả hợp lệ -->
                        <template x-if="result.eligible">
                            <div>
                                <div class="row g-2 text-center small mb-3 bsv-tabular">
                                    <div class="col-4">
                                        <div class="bsv-calc-metric-tile p-2 h-100">
                                            <div class="bsv-metric-label">BMI</div>
                                            <div class="fs-5 fw-bold bsv-ink" x-text="result.bmi"></div>
                                            <div class="bsv-metric-label" x-text="bmiCategory"></div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bsv-calc-metric-tile p-2 h-100">
                                            <div class="bsv-metric-label">BMR</div>
                                            <div class="fs-5 fw-bold bsv-ink" x-text="result.bmr"></div>
                                            <div class="bsv-metric-label">kcal/ngày</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bsv-calc-metric-tile p-2 h-100">
                                            <div class="bsv-metric-label">TDEE</div>
                                            <div class="fs-5 fw-bold bsv-accent-ink" x-text="result.tdee"></div>
                                            <div class="bsv-metric-label">kcal/ngày</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="small bsv-muted-ink mb-3 d-flex justify-content-between align-items-center px-1 bsv-tabular">
                                    <span>Mục tiêu cả ngày: <strong class="bsv-ink" x-text="result.daily_target + ' kcal'"></strong></span>
                                    <span>Sàn an toàn: <strong class="bsv-ink" x-text="result.daily_floor + ' kcal'"></strong></span>
                                </div>

                                <!-- 6 chỉ số ngưỡng bữa sáng -->
                                <div class="row g-2 mb-3 bsv-tabular">
                                    <div class="col-6">
                                        <div class="bsv-calc-metric-tile is-primary p-3 h-100">
                                            <div class="bsv-metric-label">Năng lượng (Calo)</div>
                                            <div class="h4 fw-bold bsv-accent-ink mb-0" x-text="result.targets.target_kcal + ' kcal'"></div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bsv-calc-metric-tile p-3 h-100">
                                            <div class="bsv-metric-label">Đạm (Protein · 20%)</div>
                                            <div class="h4 fw-bold nutri-text-protein mb-0" x-text="result.targets.target_protein_g + ' g'"></div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bsv-calc-metric-tile p-3 h-100">
                                            <div class="bsv-metric-label">Tinh bột (Carb · 55%)</div>
                                            <div class="h5 fw-bold nutri-text-carb mb-0" x-text="result.targets.target_carb_g + ' g'"></div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bsv-calc-metric-tile p-3 h-100">
                                            <div class="bsv-metric-label">Chất béo (Fat · 25%)</div>
                                            <div class="h5 fw-bold nutri-text-fat mb-0" x-text="result.targets.target_fat_g + ' g'"></div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bsv-calc-metric-tile p-3 h-100">
                                            <div class="bsv-metric-label">Trần Đường tự do</div>
                                            <div class="h5 fw-bold nutri-text-sugar mb-0" x-text="'≤ ' + result.targets.max_free_sugar_g + ' g'"></div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bsv-calc-metric-tile p-3 h-100">
                                            <div class="bsv-metric-label">Trần Natri (Muối)</div>
                                            <div class="h5 fw-bold nutri-text-sodium mb-0" x-text="'≤ ' + result.targets.max_sodium_mg + ' mg'"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Xác nhận phạm vi áp dụng tích cực bắt buộc (Phương án A — ngay trên nút Áp dụng) -->
                        <div
                            class="bsv-calc-confirm-box p-3 mb-3"
                            :class="{
                                'is-confirmed': eligibilityConfirmed && !confirmError,
                                'is-error': confirmError !== ''
                            }"
                        >
                            <label class="d-flex align-items-start gap-2 mb-0 min-touch" style="cursor: pointer;">
                                <input
                                    id="calcEligibilityConfirm"
                                    type="checkbox"
                                    class="form-check-input mt-1 flex-shrink-0"
                                    x-model="eligibilityConfirmed"
                                    @change="onEligibilityConfirmChanged()"
                                >
                                <span class="small bsv-ink">
                                    Tôi xác nhận <strong>đủ 18 tuổi</strong>, không mang thai/cho con bú và không mắc bệnh thận, bệnh lý nặng hay rối loạn ăn uống.
                                </span>
                            </label>

                            <template x-if="confirmError">
                                <p class="small nutri-text-danger fw-semibold mt-2 mb-0" role="alert">
                                    <i class="fa-solid fa-circle-exclamation me-1" aria-hidden="true"></i>
                                    <span x-text="confirmError"></span>
                                </p>
                            </template>
                        </div>

                        <!-- Banner xác nhận sau khi bấm Lưu -->
                        <template x-if="savedBanner">
                            <div class="alert alert-success small py-2 px-3 mb-3" role="status">
                                <div class="fw-semibold">
                                    <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
                                    <span x-text="savedBanner"></span>
                                </div>
                                <template x-if="savedReminder">
                                    <div class="mt-1" x-text="savedReminder"></div>
                                </template>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php if ($hasMenus): ?>
                                        <a href="<?= e(url('/menus')) ?>" class="btn btn-warning btn-sm min-touch d-inline-flex align-items-center px-3">Sang Từ điển món</a>
                                    <?php else: ?>
                                        <a href="<?= e(url('/')) ?>" class="btn btn-warning btn-sm min-touch d-inline-flex align-items-center px-3">Về Trang chủ</a>
                                    <?php endif; ?>
                                    <button type="button" class="btn bsv-btn-paper btn-sm min-touch px-3" data-bs-toggle="offcanvas" data-bs-target="#breakfastTrayOffcanvas">
                                        Mở Khay sáng
                                    </button>
                                </div>
                            </div>
                        </template>

                        <template x-if="clearedBanner">
                            <div class="alert alert-info small py-2 px-3 mb-3" role="status">
                                <i class="fa-solid fa-broom me-1" aria-hidden="true"></i>
                                <span x-text="clearedBanner"></span>
                            </div>
                        </template>

                        <!-- Cảnh báo nhắc xác nhận Mục 3 ngay trên nút Áp dụng -->
                        <template x-if="allergenError">
                            <div class="bsv-safety-banner-red px-3 py-2 small mb-3" role="alert">
                                <div class="fw-semibold mb-1">
                                    <i class="fa-solid fa-shield-virus me-1" aria-hidden="true"></i>
                                    Chưa xác nhận mục Dị ứng (Mục 3)
                                </div>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <span>Hãy chọn nhóm cần tránh hoặc tick "Tôi không có dị ứng" trước khi lưu.</span>
                                    <button
                                        type="button"
                                        class="btn btn-link btn-sm p-0 bsv-footer-link-accent fw-semibold text-decoration-none"
                                        @click="scrollToAllergenSection()"
                                    >
                                        Đi tới Mục 3 ↑
                                    </button>
                                </div>
                            </div>
                        </template>

                        <!-- Nút hành động -->
                        <div class="d-grid gap-2">
                            <button
                                type="button"
                                class="btn btn-warning min-touch"
                                :disabled="!result.eligible"
                                @click="submitProfile()"
                            >
                                <i class="fa-solid fa-check me-2" aria-hidden="true"></i>Áp dụng ngưỡng bữa sáng này
                            </button>
                            <button
                                type="button"
                                class="btn bsv-btn-paper btn-sm min-touch"
                                @click="clearLocalProfile()"
                            >
                                <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i>Xóa dữ liệu sức khỏe trên máy này
                            </button>
                        </div>

                        <div class="bsv-divider-top mt-3 pt-3">
                            <p class="bsv-serving-caption mb-0">
                                <i class="fa-solid fa-circle-info bsv-accent-ink me-1" aria-hidden="true"></i>
                                <strong class="bsv-ink">Miễn trừ y tế:</strong> Các ngưỡng trên được tính theo công thức phổ thông (Mifflin-St Jeor, WHO &amp; Viện Dinh dưỡng Quốc gia) phục vụ tham khảo ăn uống hằng ngày, không thay thế chẩn đoán hay phác đồ y khoa.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
