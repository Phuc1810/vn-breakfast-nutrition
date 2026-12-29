<?php
declare(strict_types=1);
/**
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
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
            <div>
                <span class="badge bg-warning text-dark mb-2">
                    <i class="fa-solid fa-lock me-1" aria-hidden="true"></i>100% Cục bộ trên trình duyệt · Không gửi lên máy chủ
                </span>
                <h1 class="h2 fw-bold mb-1">
                    Tính Ngưỡng <span class="text-warning">Bữa Sáng Cá Nhân</span>
                </h1>
                <p class="text-secondary small mb-0">
                    Xác định ngưỡng 6 chỉ số cho 1 bữa sáng (Calo, Đạm, Carb, Fat, Đường tự do, Natri) dựa trên thể trạng, mục tiêu, bệnh nền nhẹ và 11 nhóm dị ứng.
                </p>
            </div>
            <div>
                <span
                    class="badge"
                    :class="hasSavedProfile ? 'badge-nutri-safe' : 'badge-nutri-warn'"
                    x-text="hasSavedProfile ? 'Đang dùng hồ sơ đã lưu của bạn' : 'Thông số mẫu — hãy chỉnh theo cơ thể bạn'"
                ></span>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- CỘT TRÁI: FORM THÔNG SỐ, SÀNG LỌC, BỆNH NỀN & DỊ ỨNG -->
            <div class="col-lg-7 d-grid gap-4">

                <!-- 1. Sàng lọc đối tượng ngoài phạm vi (Client-only) -->
                <div class="card bg-black bg-opacity-50 border-secondary">
                    <div class="card-body">
                        <h2 class="h6 text-warning fw-bold mb-2">
                            <i class="fa-solid fa-user-shield me-2" aria-hidden="true"></i>1. Sàng lọc phạm vi an toàn (Người trưởng thành ≥ 18 tuổi)
                        </h2>
                        <p class="small text-secondary mb-3">
                            Câu hỏi dưới đây chỉ dùng để sàng lọc ngay trên trình duyệt — <strong>tuyệt đối không lưu lại và không gửi lên máy chủ</strong>.
                        </p>
                        <div class="d-grid gap-2">
                            <label class="d-flex align-items-start gap-2 p-2 rounded border border-secondary bg-dark bg-opacity-50 min-touch" style="cursor: pointer;">
                                <input
                                    type="checkbox"
                                    class="form-check-input mt-1 flex-shrink-0"
                                    x-model="is_pregnant_or_lactating"
                                    @change="markEdited()"
                                >
                                <span class="small">Tôi đang <strong>mang thai hoặc cho con bú</strong></span>
                            </label>
                            <label class="d-flex align-items-start gap-2 p-2 rounded border border-secondary bg-dark bg-opacity-50 min-touch" style="cursor: pointer;">
                                <input
                                    type="checkbox"
                                    class="form-check-input mt-1 flex-shrink-0"
                                    x-model="has_excluded_medical_condition"
                                    @change="markEdited()"
                                >
                                <span class="small">Tôi có <strong>bệnh thận, bệnh lý nặng cần phác đồ lâm sàng hoặc rối loạn ăn uống</strong></span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 2. Thông số cơ thể & Mục tiêu -->
                <div class="card bg-black bg-opacity-50 border-secondary">
                    <div class="card-body">
                        <h2 class="h6 text-warning fw-bold mb-3">
                            <i class="fa-solid fa-sliders me-2" aria-hidden="true"></i>2. Thông số cơ thể &amp; Mục tiêu bữa sáng
                        </h2>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label small text-light">Giới tính</label>
                                <div class="btn-group w-100" role="group" aria-label="Chọn giới tính">
                                    <button
                                        type="button"
                                        class="btn min-touch"
                                        :class="gender === 'male' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="gender = 'male'; markEdited()"
                                    >
                                        <i class="fa-solid fa-mars me-1" aria-hidden="true"></i>Nam
                                    </button>
                                    <button
                                        type="button"
                                        class="btn min-touch"
                                        :class="gender === 'female' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="gender = 'female'; markEdited()"
                                    >
                                        <i class="fa-solid fa-venus me-1" aria-hidden="true"></i>Nữ
                                    </button>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label for="calcBirthDate" class="form-label small text-light">Ngày sinh (từ 18 tuổi)</label>
                                <input
                                    id="calcBirthDate"
                                    type="date"
                                    class="form-control bg-dark text-light border-secondary min-touch"
                                    x-model="birth_date"
                                    @input="markEdited()"
                                >
                            </div>

                            <div class="col-sm-6">
                                <label for="calcHeight" class="form-label small text-light">Chiều cao (cm: 100 – 230)</label>
                                <input
                                    id="calcHeight"
                                    type="number"
                                    min="100"
                                    max="230"
                                    step="1"
                                    class="form-control bg-dark text-light border-secondary min-touch"
                                    x-model.number="height_cm"
                                    @input="markEdited()"
                                >
                            </div>

                            <div class="col-sm-6">
                                <label for="calcWeight" class="form-label small text-light">Cân nặng (kg: 30 – 200)</label>
                                <input
                                    id="calcWeight"
                                    type="number"
                                    min="30"
                                    max="200"
                                    step="0.5"
                                    class="form-control bg-dark text-light border-secondary min-touch"
                                    x-model.number="weight_kg"
                                    @input="markEdited()"
                                >
                            </div>

                            <div class="col-12">
                                <label for="calcActivity" class="form-label small text-light">Mức độ vận động hằng ngày</label>
                                <select
                                    id="calcActivity"
                                    class="form-select bg-dark text-light border-secondary min-touch"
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
                                <label class="form-label small text-light">Mục tiêu dinh dưỡng</label>
                                <div class="row g-2">
                                    <div class="col-sm-4">
                                        <button
                                            type="button"
                                            class="btn w-100 min-touch small"
                                            :disabled="isUnderweight"
                                            :class="(!isUnderweight && goal === 'lose_weight') ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                            @click="if (!isUnderweight) { goal = 'lose_weight'; markEdited(); }"
                                        >
                                            <i class="fa-solid fa-feather me-1" aria-hidden="true"></i>Giảm cân (25%)
                                        </button>
                                    </div>
                                    <div class="col-sm-4">
                                        <button
                                            type="button"
                                            class="btn w-100 min-touch small"
                                            :class="(goal === 'maintain' || (isUnderweight && goal === 'lose_weight')) ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                            @click="goal = 'maintain'; markEdited()"
                                        >
                                            <i class="fa-solid fa-scale-balanced me-1" aria-hidden="true"></i>Giữ dáng (27%)
                                        </button>
                                    </div>
                                    <div class="col-sm-4">
                                        <button
                                            type="button"
                                            class="btn w-100 min-touch small"
                                            :class="goal === 'gain_muscle' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                            @click="goal = 'gain_muscle'; markEdited()"
                                        >
                                            <i class="fa-solid fa-dumbbell me-1" aria-hidden="true"></i>Tăng cơ (30%)
                                        </button>
                                    </div>
                                </div>

                                <template x-if="isUnderweight">
                                    <div class="alert alert-warning py-2 px-3 small mt-2 mb-0" role="status">
                                        <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                                        BMI của bạn là <strong x-text="result.bmi"></strong> (&lt; 18.5 — thiếu cân). Hệ thống tự khóa mục tiêu <strong>Giảm cân</strong> và chuyển sang <strong>Giữ dáng</strong> để bảo vệ sức khỏe.
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Nhóm bệnh nền nhẹ -->
                <div class="card bg-black bg-opacity-50 border-secondary">
                    <div class="card-body">
                        <h2 class="h6 text-warning fw-bold mb-2">
                            <i class="fa-solid fa-heart-pulse me-2" aria-hidden="true"></i>3. Tình trạng sức khỏe / Bệnh nền nhẹ (tùy chọn)
                        </h2>
                        <p class="small text-secondary mb-3">
                            Chỉ hỗ trợ 3 nhóm dưới đây (<strong>mỡ máu và gout hiện chưa hỗ trợ</strong> do thiếu dữ liệu chuẩn hóa chất béo bão hòa và purin trong món sáng ngoài quán).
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
                                <label class="d-flex align-items-start gap-2 p-2 rounded border border-secondary bg-dark bg-opacity-50 min-touch" style="cursor: pointer;">
                                    <input
                                        type="checkbox"
                                        class="form-check-input mt-1 flex-shrink-0"
                                        :checked="conditions.includes(<?= e(json_encode($condCode)) ?>)"
                                        @change="toggleCondition(<?= e(json_encode($condCode)) ?>)"
                                    >
                                    <span class="small">
                                        <strong class="text-light"><?= e($condLabel) ?></strong>
                                        <?php if ($condHint !== ''): ?>
                                            <span class="d-block text-secondary"><?= e($condHint) ?></span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 4. 11 mã Dị ứng & Không dung nạp chuẩn -->
                <div class="card bg-black bg-opacity-50 border-secondary">
                    <div class="card-body">
                        <h2 class="h6 text-warning fw-bold mb-2">
                            <i class="fa-solid fa-shield-virus me-2" aria-hidden="true"></i>4. Dị ứng &amp; Không dung nạp thực phẩm (11 nhóm chuẩn)
                        </h2>
                        <p class="small text-secondary mb-3">
                            Hãy xác nhận rõ tình trạng của bạn (chọn các chất cần tránh <em>hoặc</em> tick <strong>"Tôi không có"</strong>) để hệ thống hiển thị chính xác huy hiệu an toàn.
                        </p>

                        <!-- Tùy chọn tường minh: Tôi không có -->
                        <label
                            class="d-flex align-items-center gap-2 p-3 rounded border mb-3 min-touch"
                            :class="noAllergyChecked ? 'border-success bg-success bg-opacity-10' : 'border-warning bg-dark bg-opacity-50'"
                            style="cursor: pointer;"
                        >
                            <input
                                type="checkbox"
                                class="form-check-input mt-0 flex-shrink-0"
                                :checked="noAllergyChecked"
                                @change="toggleNoAllergy()"
                            >
                            <span class="small fw-semibold text-light">
                                Tôi không có dị ứng / không dung nạp thực phẩm nào
                            </span>
                        </label>

                        <div class="row g-2">
                            <?php foreach ($allergens as $code => $meta): ?>
                                <?php
                                    $kind = (string)($meta['kind'] ?? 'allergy');
                                    $kindLabel = match ($kind) {
                                        'intolerance' => 'Không dung nạp',
                                        'other'       => 'Khác',
                                        default       => 'Dị ứng',
                                    };
                                    $kindBadgeClass = match ($kind) {
                                        'intolerance' => 'bg-info bg-opacity-25 text-info border border-info border-opacity-50',
                                        'other'       => 'bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50',
                                        default       => 'bg-danger bg-opacity-25 text-danger-emphasis text-light border border-danger border-opacity-50',
                                    };
                                ?>
                                <div class="col-md-6">
                                    <label
                                        class="d-flex align-items-start gap-2 p-2 rounded border h-100 min-touch"
                                        :class="allergies.includes(<?= e(json_encode($code)) ?>) ? 'border-danger bg-danger bg-opacity-10' : 'border-secondary bg-dark bg-opacity-50'"
                                        style="cursor: pointer;"
                                    >
                                        <input
                                            type="checkbox"
                                            class="form-check-input mt-1 flex-shrink-0"
                                            :checked="allergies.includes(<?= e(json_encode($code)) ?>)"
                                            @change="toggleAllergen(<?= e(json_encode($code)) ?>)"
                                        >
                                        <span class="small">
                                            <span class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <strong class="text-light"><?= e((string)$meta['label']) ?></strong>
                                                <span class="badge <?= e($kindBadgeClass) ?>" style="font-size: 0.68rem;"><?= e($kindLabel) ?></span>
                                            </span>
                                            <span class="d-block text-secondary" style="font-size: 0.78rem;"><?= e((string)$meta['note']) ?></span>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <template x-if="hasOtherAllergen">
                            <div class="alert alert-warning py-2 px-3 small mt-3 mb-0" role="status">
                                <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
                                Bạn đã chọn <strong>Chất cần tránh khác ngoài danh sách</strong>: hệ thống sẽ không hiển thị huy hiệu Xanh và luôn nhắc bạn hỏi trực tiếp người bán trước khi ăn.
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- CỘT PHẢI: KẾT QUẢ 6 CHỈ SỐ REAL-TIME (STICKY DESKTOP) -->
            <div class="col-lg-5">
                <div class="position-sticky" style="top: 5rem;">
                    <div class="card bg-black bg-opacity-50 border-warning">
                        <div class="card-body">
                            <h2 class="h5 text-warning fw-bold mb-3">
                                <i class="fa-solid fa-chart-pie me-2" aria-hidden="true"></i>Ngưỡng 1 Bữa Sáng Của Bạn
                            </h2>

                            <!-- Chặn tính toán nếu không đủ điều kiện sàng lọc / sai khoảng -->
                            <template x-if="!result.eligible">
                                <div class="alert alert-danger small mb-3" role="alert">
                                    <div class="fw-bold mb-1">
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
                                    <div class="row g-2 text-center small mb-3">
                                        <div class="col-4">
                                            <div class="p-2 rounded bg-dark border border-secondary h-100">
                                                <div class="text-secondary">BMI</div>
                                                <div class="fs-5 fw-bold text-light" x-text="result.bmi"></div>
                                                <div class="text-secondary" style="font-size: 0.72rem;" x-text="bmiCategory"></div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-2 rounded bg-dark border border-secondary h-100">
                                                <div class="text-secondary">BMR</div>
                                                <div class="fs-5 fw-bold text-light" x-text="result.bmr"></div>
                                                <div class="text-secondary" style="font-size: 0.72rem;">kcal/ngày</div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-2 rounded bg-dark border border-secondary h-100">
                                                <div class="text-secondary">TDEE</div>
                                                <div class="fs-5 fw-bold text-warning" x-text="result.tdee"></div>
                                                <div class="text-secondary" style="font-size: 0.72rem;">kcal/ngày</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="small text-secondary mb-3 d-flex justify-content-between align-items-center px-1">
                                        <span>Mục tiêu cả ngày: <strong class="text-light" x-text="result.daily_target + ' kcal'"></strong></span>
                                        <span>Sàn an toàn: <strong class="text-light" x-text="result.daily_floor + ' kcal'"></strong></span>
                                    </div>

                                    <!-- 6 chỉ số ngưỡng bữa sáng -->
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <div class="p-3 rounded bg-dark border border-warning border-opacity-50">
                                                <div class="small text-secondary">Năng lượng (Calo)</div>
                                                <div class="h4 fw-bold text-warning mb-0" x-text="result.targets.target_kcal + ' kcal'"></div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 rounded bg-dark border border-secondary">
                                                <div class="small text-secondary">Đạm (Protein · 20%)</div>
                                                <div class="h4 fw-bold nutri-text-protein mb-0" x-text="result.targets.target_protein_g + ' g'"></div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 rounded bg-dark border border-secondary">
                                                <div class="small text-secondary">Tinh bột (Carb · 55%)</div>
                                                <div class="h5 fw-bold nutri-text-carb mb-0" x-text="result.targets.target_carb_g + ' g'"></div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 rounded bg-dark border border-secondary">
                                                <div class="small text-secondary">Chất béo (Fat · 25%)</div>
                                                <div class="h5 fw-bold nutri-text-fat mb-0" x-text="result.targets.target_fat_g + ' g'"></div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 rounded bg-dark border border-secondary">
                                                <div class="small text-secondary">Trần Đường tự do</div>
                                                <div class="h5 fw-bold nutri-text-sugar mb-0" x-text="'≤ ' + result.targets.max_free_sugar_g + ' g'"></div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-3 rounded bg-dark border border-secondary">
                                                <div class="small text-secondary">Trần Natri (Muối)</div>
                                                <div class="h5 fw-bold nutri-text-sodium mb-0" x-text="'≤ ' + result.targets.max_sodium_mg + ' mg'"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- Banner xác nhận sau khi bấm Lưu (Quyết định #4) -->
                            <template x-if="savedBanner">
                                <div class="alert alert-success small py-2 px-3 mb-3" role="status">
                                    <div class="fw-semibold">
                                        <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
                                        <span x-text="savedBanner"></span>
                                    </div>
                                    <template x-if="savedReminder">
                                        <div class="mt-1 text-dark" x-text="savedReminder"></div>
                                    </template>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <?php if ($hasMenus): ?>
                                            <a href="<?= e(url('/menus')) ?>" class="btn btn-dark btn-sm">Sang Từ điển món</a>
                                        <?php else: ?>
                                            <a href="<?= e(url('/')) ?>" class="btn btn-dark btn-sm">Về Trang chủ gợi ý 10s</a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="offcanvas" data-bs-target="#breakfastTrayOffcanvas">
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

                            <!-- Nút hành động -->
                            <div class="d-grid gap-2">
                                <button
                                    type="button"
                                    class="btn btn-warning fw-semibold min-touch"
                                    :disabled="!result.eligible"
                                    @click="saveProfile()"
                                >
                                    <i class="fa-solid fa-check me-2" aria-hidden="true"></i>Áp dụng ngưỡng bữa sáng này
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm min-touch"
                                    @click="clearLocalProfile()"
                                >
                                    <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i>Xóa dữ liệu sức khỏe trên máy này
                                </button>
                            </div>

                            <hr class="border-secondary my-3">
                            <p class="small text-secondary mb-0">
                                <i class="fa-solid fa-circle-info text-warning me-1" aria-hidden="true"></i>
                                <strong>Miễn trừ y tế:</strong> Các ngưỡng trên được tính theo công thức phổ thông (Mifflin-St Jeor, WHO &amp; Viện Dinh dưỡng Quốc gia) phục vụ tham khảo ăn uống hằng ngày, không thay thế chẩn đoán hay phác đồ y khoa.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
