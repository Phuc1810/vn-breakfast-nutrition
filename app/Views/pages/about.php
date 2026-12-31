<?php
declare(strict_types=1);

$rules = is_array($rulesConfig ?? null) ? $rulesConfig : [];
$defaults = is_array($rules['default_targets'] ?? null) ? $rules['default_targets'] : [
    'target_kcal'      => 500,
    'target_protein_g' => 25,
    'target_carb_g'    => 69,
    'target_fat_g'     => 14,
    'max_free_sugar_g' => 10,
    'max_sodium_mg'    => 600,
];
$allergenList = is_array($allergens ?? null) ? $allergens : [];
$conditionList = is_array($conditions ?? null) ? $conditions : [];
$reportHref = (string)($reportUrl ?? '');
$isMailto = str_starts_with($reportHref, 'mailto:');

$conditionDetails = [
    'stomach'      => 'Cảnh báo món cay, chua, chiên ngập dầu và cà phê dùng khi bụng rỗng.',
    'prediabetes'  => 'Giảm mức Đường tự do tối đa còn 6 g mỗi bữa và lưu ý các món GI Cao.',
    'hypertension' => 'Giảm mức Natri tối đa còn 500 mg mỗi bữa và lưu ý món mắm đậm, dưa muối.',
];

$aboutInitConfig = [
    'defaults'   => $defaults,
    'allergens'  => $allergenList,
    'dishImages' => [
        'low'    => asset('assets/img/sua_dau.png'),
        'medium' => asset('assets/img/pho_bo.png'),
        'high'   => asset('assets/img/banh_mi_thit.png'),
    ],
];
?>
<div
    x-data="aboutPage(<?= e((string)json_encode($aboutInitConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>)"
    x-init="init()"
>
    <!-- Thanh tiến độ đọc 2px Terracotta chạy sát dưới Header -->
    <div class="bsv-read-progress-track" aria-hidden="true">
        <div class="bsv-read-progress-fill" :style="'width: ' + readProgressPct + '%'"></div>
    </div>

    <!-- =================================================================== -->
    <!-- FULL-BLEED VIDEO MASTHEAD TRÀN SAU ADAPTIVE HEADER                  -->
    <!-- =================================================================== -->
    <section class="bsv-about-hero" aria-label="Giới thiệu Bếp Sáng Việt">
        <video
            x-ref="aboutHeroVideo"
            class="bsv-about-hero-video"
            autoplay
            muted
            loop
            playsinline
            preload="auto"
            aria-hidden="true"
        >
            <source src="<?= e(asset('assets/video/hero_gioithieu.mp4')) ?>" type="video/mp4">
        </video>
        <div class="bsv-about-hero-scrim" aria-hidden="true"></div>

        <button
            type="button"
            class="bsv-about-video-btn min-touch d-inline-flex align-items-center gap-2"
            @click="toggleVideo()"
            :aria-label="videoPaused ? 'Phát video nền' : 'Tạm dừng video nền'"
        >
            <i class="fa-solid" :class="videoPaused ? 'fa-play' : 'fa-pause'" aria-hidden="true"></i>
            <span class="d-none d-sm-inline" x-text="videoPaused ? 'Phát nền' : 'Tạm dừng'">Tạm dừng</span>
        </button>

        <div class="container bsv-about-container bsv-about-hero-stage">
            <div class="bsv-about-hero-copy text-center">
                <h1 class="bsv-about-hero-title mb-3">
                    Hiểu rõ <em>bữa sáng Việt</em> trong 2 phút
                </h1>
                <p class="bsv-about-hero-lead mb-0">
                    <?= e((string)config('name', 'Bếp Sáng Việt')) ?> là dự án cộng đồng phi lợi nhuận giúp người trưởng thành từ 18 tuổi hiểu nhanh dinh dưỡng đằng sau từng tô phở, ổ bánh mì, ly cà phê — dễ hiểu, minh bạch và hoàn toàn riêng tư trên máy của bạn.
                </p>
            </div>

            <!-- Thanh Warm Smoked Glass: 3 Mỏ neo + 5 Pill nhảy mục lục nằm trực tiếp trên Video -->
            <div class="bsv-about-glass-dock p-3 p-sm-4">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-5">
                        <div class="bsv-about-glass-stats">
                            <div class="bsv-about-glass-stat">
                                <div class="bsv-about-glass-num bsv-tabular">6</div>
                                <div class="bsv-about-glass-label">Dưỡng chất</div>
                            </div>
                            <div class="bsv-about-glass-stat">
                                <div class="bsv-about-glass-num bsv-tabular">3 bậc</div>
                                <div class="bsv-about-glass-label">Chỉ số GI</div>
                            </div>
                            <div class="bsv-about-glass-stat">
                                <div class="bsv-about-glass-num bsv-tabular">11</div>
                                <div class="bsv-about-glass-label">Nhóm dị ứng</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <nav aria-label="Mục lục trang giới thiệu" class="d-flex flex-wrap justify-content-center justify-content-lg-end gap-2">
                            <a href="#sec-nutrients" class="bsv-about-glass-pill">6 dưỡng chất</a>
                            <a href="#sec-gi" class="bsv-about-glass-pill">Đồ thị GI</a>
                            <a href="#sec-methodology" class="bsv-about-glass-pill">Nguồn &amp; Công thức</a>
                            <a href="#sec-safety" class="bsv-about-glass-pill">Dị ứng &amp; Sức khỏe</a>
                            <a href="#aboutMedicalDisclaimer" class="bsv-about-glass-pill">Miễn trừ y tế</a>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container bsv-about-container pt-5 pb-5">

        <!-- =============================================================== -->
        <!-- TẦNG 1: TRẠM KHÁM PHÁ 6 DƯỠNG CHẤT (KIM CÂN BẰNG TƯƠNG TÁC)     -->
        <!-- =============================================================== -->
        <section id="sec-nutrients" class="bsv-about-anchor mb-5" data-reveal-section>
            <div class="mb-4">
                <h2 class="bsv-section-heading mb-1">6 dưỡng chất chính trong một bữa sáng</h2>
                <p class="small bsv-muted-ink mb-0">
                    Chọn một dưỡng chất bên trái rồi thử gạt mức <strong>Thiếu · Vừa đủ · Dư</strong> để xem cơ thể phản ứng ra sao.
                </p>
            </div>

            <div class="bsv-surface-card p-3 p-sm-4">
                <div class="row g-4 align-items-stretch">
                    <!-- Danh sách 6 nút chọn bên trái -->
                    <div class="col-lg-5">
                        <div class="row g-2">
                            <template x-for="nut in nutrients" :key="nut.id">
                                <div class="col-6 col-lg-12">
                                    <button
                                        type="button"
                                        class="bsv-nut-nav-btn"
                                        :class="{ 'is-active': activeNutrientId === nut.id }"
                                        @click="selectNutrient(nut.id)"
                                    >
                                        <span class="d-flex align-items-center gap-2 min-w-0">
                                            <span class="bsv-about-dot" :class="nut.dotClass" aria-hidden="true"></span>
                                            <span class="small fw-semibold bsv-ink text-truncate" x-text="nut.name"></span>
                                        </span>
                                        <span class="bsv-serving-caption fw-bold bsv-tabular flex-shrink-0" :class="nut.valClass" x-text="nut.short"></span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Sân khấu kim cân bằng bên phải -->
                    <div class="col-lg-7 d-flex flex-column">
                        <div class="bsv-parchment-panel h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-4">
                            <div>
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="bsv-about-dot" :class="activeNutrient.dotClass" aria-hidden="true"></span>
                                            <h3 class="h5 fw-semibold bsv-ink mb-0" x-text="activeNutrient.name">Năng lượng</h3>
                                        </div>
                                        <div class="bsv-serving-caption" x-text="activeNutrient.sub"></div>
                                    </div>
                                    <span class="bsv-detail-weight-pill bsv-tabular" :class="activeNutrient.valClass" x-text="activeNutrient.short"></span>
                                </div>

                                <!-- Thanh cân bằng + Kim trượt mượt -->
                                <div class="mb-3">
                                    <div class="bsv-gauge-track mb-3" aria-hidden="true">
                                        <template x-if="activeNutrient.group === 'balance'">
                                            <div class="d-flex w-100 h-100">
                                                <div class="bsv-gauge-seg is-low flex-fill"></div>
                                                <div class="bsv-gauge-seg is-good flex-fill"></div>
                                                <div class="bsv-gauge-seg is-high flex-fill"></div>
                                            </div>
                                        </template>
                                        <template x-if="activeNutrient.group === 'limit'">
                                            <div class="d-flex w-100 h-100">
                                                <div class="bsv-gauge-seg is-good flex-fill"></div>
                                                <div class="bsv-gauge-seg is-high flex-fill"></div>
                                            </div>
                                        </template>
                                        <div
                                            class="bsv-gauge-needle"
                                            :class="'is-' + activeNutrientState"
                                            :style="'left: ' + gaugeNeedlePct + '%'"
                                        ></div>
                                    </div>

                                    <div class="row g-2">
                                        <template x-if="activeNutrient.group === 'balance'">
                                            <div class="col-4">
                                                <button
                                                    type="button"
                                                    class="bsv-nut-state-btn w-100"
                                                    :class="{ 'is-active-low': activeNutrientState === 'low' }"
                                                    @click="setNutrientState('low')"
                                                >Nếu thiếu</button>
                                            </div>
                                        </template>
                                        <div :class="activeNutrient.group === 'limit' ? 'col-6' : 'col-4'">
                                            <button
                                                type="button"
                                                class="bsv-nut-state-btn w-100"
                                                :class="{ 'is-active-good': activeNutrientState === 'good' }"
                                                @click="setNutrientState('good')"
                                                x-text="activeNutrient.group === 'limit' ? 'Giữ trong mức' : 'Khi vừa đủ'"
                                            >Khi vừa đủ</button>
                                        </div>
                                        <div :class="activeNutrient.group === 'limit' ? 'col-6' : 'col-4'">
                                            <button
                                                type="button"
                                                class="bsv-nut-state-btn w-100"
                                                :class="{ 'is-active-high': activeNutrientState === 'high' }"
                                                @click="setNutrientState('high')"
                                                x-text="activeNutrient.group === 'limit' ? 'Nếu vượt mức' : 'Nếu dư'"
                                            >Nếu dư</button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Hộp giải thích tập trung 1 trạng thái -->
                                <div class="bsv-nut-feedback bsv-about-panel-in" :class="'is-' + activeNutrientState">
                                    <div class="small fw-bold bsv-ink mb-1" x-text="activeNutrientContent.title"></div>
                                    <p class="small bsv-body-ink mb-0" x-text="activeNutrientContent.body"></p>
                                </div>
                            </div>

                            <div class="bsv-aged-panel px-3 py-2 small bsv-body-ink" x-text="activeNutrientContent.example"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- TẦNG 2: ĐỒ THỊ ĐƯỜNG HUYẾT GI 3 GIỜ TỰ VẼ NÉT BẰNG SVG          -->
        <!-- =============================================================== -->
        <section id="sec-gi" class="bsv-about-anchor mb-5" data-reveal-section>
            <div class="bsv-surface-card p-3 p-sm-4 p-lg-5">
                <div class="row g-3 align-items-end mb-4">
                    <div class="col-lg-7">
                        <h2 class="bsv-section-heading mb-1">Chỉ số đường huyết (GI) ảnh hưởng thế nào sau khi ăn?</h2>
                        <p class="small bsv-muted-ink mb-0">
                            Chọn từng bậc GI để xem đường huyết tăng – giảm trong 3 giờ sau bữa sáng và các món quen thuộc tương ứng.
                        </p>
                    </div>
                    <div class="col-lg-5">
                        <div class="row g-2" role="tablist" aria-label="Chọn bậc chỉ số đường huyết GI">
                            <div class="col-4">
                                <button
                                    type="button"
                                    class="bsv-gi-tier-btn text-center p-2"
                                    :class="{ 'is-active-low': activeGi === 'low' }"
                                    :aria-selected="activeGi === 'low'"
                                    @click="selectGi('low')"
                                >
                                    <div class="small fw-semibold bsv-gi-text-low">GI Thấp</div>
                                    <div class="bsv-serving-caption">55 trở xuống</div>
                                </button>
                            </div>
                            <div class="col-4">
                                <button
                                    type="button"
                                    class="bsv-gi-tier-btn text-center p-2"
                                    :class="{ 'is-active-medium': activeGi === 'medium' }"
                                    :aria-selected="activeGi === 'medium'"
                                    @click="selectGi('medium')"
                                >
                                    <div class="small fw-semibold bsv-gi-text-high">Trung bình</div>
                                    <div class="bsv-serving-caption">56 đến 69</div>
                                </button>
                            </div>
                            <div class="col-4">
                                <button
                                    type="button"
                                    class="bsv-gi-tier-btn text-center p-2"
                                    :class="{ 'is-active-high': activeGi === 'high' }"
                                    :aria-selected="activeGi === 'high'"
                                    @click="selectGi('high')"
                                >
                                    <div class="small fw-semibold nutri-text-danger">GI Cao</div>
                                    <div class="bsv-serving-caption">70 trở lên</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4 align-items-stretch">
                    <!-- Đồ thị đường cong SVG tự vẽ nét (7 cột) -->
                    <div class="col-lg-7 d-flex flex-column">
                        <div class="bsv-parchment-panel h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-3">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                                <span class="fw-semibold bsv-ink">Biến thiên đường huyết trong 3 giờ sau ăn (minh họa)</span>
                                <span class="badge" :class="giData.badgeClass" x-text="giData.badge"></span>
                            </div>

                            <template x-for="rk in [giRenderKey]" :key="rk">
                                <svg viewBox="0 0 420 190" class="w-100" role="img" :aria-label="'Đồ thị đường huyết ' + giData.badge">
                                    <rect x="36" y="90" width="360" height="44" rx="4" fill="rgba(21,128,61,0.06)"></rect>
                                    <line x1="36" y1="90" x2="396" y2="90" stroke="#d1c9bf" stroke-dasharray="4 4" stroke-width="1"></line>
                                    <line x1="36" y1="168" x2="396" y2="168" stroke="#d1c9bf" stroke-width="1.2"></line>
                                    <text x="40" y="104" font-size="10" fill="#15803d">Vùng năng lượng ổn định</text>
                                    <path :d="giData.area" :fill="giData.fill" class="bsv-about-panel-in"></path>
                                    <path :d="giData.path" fill="none" :stroke="giData.color" stroke-width="3.2" stroke-linecap="round" class="bsv-gi-curve-path"></path>
                                    <circle :cx="giData.peakX" :cy="giData.peakY" r="5.5" :fill="giData.color" stroke="#fef9ef" stroke-width="2" class="bsv-about-panel-in"></circle>
                                    <text :x="giData.labelX" :y="giData.labelY" font-size="11" font-weight="600" :fill="giData.color" class="bsv-about-panel-in" x-text="giData.peakLabel"></text>
                                    <text x="36" y="184" font-size="10.5" fill="#808988">0 giờ (vừa ăn)</text>
                                    <text x="150" y="184" font-size="10.5" fill="#808988">1 giờ</text>
                                    <text x="266" y="184" font-size="10.5" fill="#808988">2 giờ</text>
                                    <text x="372" y="184" font-size="10.5" fill="#808988">3 giờ</text>
                                </svg>
                            </template>

                            <p class="bsv-serving-caption mb-0" x-text="giData.caption"></p>
                        </div>
                    </div>

                    <!-- Khung trưng bày ảnh PNG tách nền thật + Mẹo giảm GI (5 cột) -->
                    <div class="col-lg-5 d-flex flex-column">
                        <div class="bsv-parchment-panel h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-3">
                            <template x-for="rk2 in [giRenderKey]" :key="'dish-' + rk2">
                                <div class="text-center bsv-about-panel-in">
                                    <div class="bsv-gi-dish-stage mb-2">
                                        <img :src="giData.dishImg" :alt="giData.dishName" loading="lazy" data-fallback-dish>
                                    </div>
                                    <div class="small fw-semibold bsv-ink mb-2" x-text="'Ví dụ tiêu biểu: ' + giData.dishName"></div>
                                    <div class="d-flex flex-wrap justify-content-center gap-1">
                                        <template x-for="ex in giData.examples" :key="ex">
                                            <span class="bsv-dish-type-pill" x-text="ex"></span>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div class="bsv-aged-panel px-3 py-2 small bsv-body-ink">
                                <strong class="bsv-accent-ink">Mẹo giữ no lâu:</strong>
                                Khi ăn món GI Cao như bánh mì trắng hay xôi, hãy kết hợp thêm trứng hoặc thịt nạc và rau củ để làm chậm hấp thu đường.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- TẦNG 3: NGUỒN DỮ LIỆU & CÁCH TÍNH MINH BẠCH (6 : 6 BẰNG CHÂN)   -->
        <!-- GIỮ TRỌN VẸN NGUYÊN TẮC ĐIỂM CÂN BẰNG + 2 ACCORDION CÔNG THỨC   -->
        <!-- =============================================================== -->
        <section id="sec-methodology" class="bsv-about-anchor mb-5" data-reveal-section>
            <div class="mb-4">
                <h2 class="bsv-section-heading mb-1">Nguồn dữ liệu &amp; Cách tính minh bạch</h2>
                <p class="small bsv-muted-ink mb-0">
                    Toàn bộ số liệu được đối chiếu từ tài liệu dinh dưỡng chuẩn công khai; công thức tính hiển thị đầy đủ để bạn dễ kiểm chứng.
                </p>
            </div>

            <div class="row g-4 align-items-stretch">
                <!-- Trái: Nguồn sao chiếu & Cách ước lượng Đường tự do -->
                <div class="col-lg-6 d-flex flex-column" id="aboutDataSources">
                    <div class="bsv-surface-card h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <h3 class="h6 fw-semibold bsv-ink mb-2">
                                <i class="fa-solid fa-book-medical bsv-accent-ink me-2" aria-hidden="true"></i>
                                Nguồn tham chiếu dinh dưỡng
                            </h3>
                            <p class="small bsv-muted-ink mb-2">
                                Số liệu từng món sáng được tổng hợp theo định lượng gram nguyên liệu thực tế từ:
                            </p>
                            <ul class="small bsv-body-ink ps-3 mb-0 d-grid gap-1">
                                <li><em>Bảng thành phần thực phẩm Việt Nam</em> — <strong>Viện Dinh dưỡng Quốc gia</strong>.</li>
                                <li><em>USDA FoodData Central</em> cho các nguyên liệu mở rộng chưa có trong bảng nội địa.</li>
                                <li>Nhãn dinh dưỡng công bố tiêu chuẩn của sữa đặc, sữa hộp và gia vị đóng gói.</li>
                            </ul>
                        </div>

                        <hr class="my-1">

                        <div>
                            <h3 class="h6 fw-semibold bsv-ink mb-2">
                                <i class="fa-solid fa-cubes-stacked nutri-text-sugar me-2" aria-hidden="true"></i>
                                Cách ước lượng Đường tự do
                            </h3>
                            <p class="small bsv-muted-ink mb-0">
                                Tính tổng lượng đường bổ sung trong quá trình pha chế (đường cát, đường phèn, sữa đặc có đường, mật ong, nước cốt ngọt, sốt chấm ngọt). <strong class="bsv-ink">Không tính</strong> đường tự nhiên trong trái cây nguyên quả hay sữa tươi không đường; các lựa chọn như <em>"Ít đường"</em> hay <em>"Không sữa đặc"</em> được trừ trực tiếp theo định lượng thực tế.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Phải: Nguyên tắc Điểm Cân Bằng + 2 Accordion công thức đầy đủ -->
                <div class="col-lg-6 d-flex flex-column" id="aboutFormulas">
                    <div class="bsv-surface-card h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <h3 class="h6 fw-semibold bsv-ink mb-2">
                                <i class="fa-solid fa-scale-balanced bsv-accent-ink me-2" aria-hidden="true"></i>
                                Nguyên tắc Điểm Cân Bằng &amp; An toàn
                            </h3>
                            <ul class="small bsv-body-ink ps-3 mb-0 d-grid gap-2">
                                <li><strong>Ưu tiên an toàn tuyệt đối:</strong> Cảnh báo dị ứng hoặc bệnh nền Đỏ luôn nằm trên cùng và tách biệt hoàn toàn với điểm cân bằng.</li>
                                <li><strong>Chống nhầm nhịn đói là cân bằng:</strong> Bữa sáng dưới 35% mục tiêu năng lượng sẽ bị giới hạn điểm tối đa 45 trên 100.</li>
                                <li><strong>Mức cảnh báo rõ ràng:</strong> Hơi vượt mức gợi ý sẽ hiện nhãn <strong>Vàng</strong>; vượt nhiều (trên 1,5 lần mức gợi ý) sẽ hiện nhãn <strong>Đỏ</strong>.</li>
                            </ul>
                        </div>

                        <div class="d-grid gap-2">
                            <!-- Accordion 1: Công thức BMR, TDEE & Tỷ lệ bữa sáng -->
                            <div class="bsv-about-accordion">
                                <button
                                    type="button"
                                    class="bsv-about-accordion-btn"
                                    :aria-expanded="openBmr"
                                    @click="openBmr = !openBmr"
                                >
                                    <span>Xem công thức tính BMR, TDEE &amp; Tỷ lệ bữa sáng</span>
                                    <i class="fa-solid fa-chevron-down bsv-about-chev" :class="{ 'is-open': openBmr }" aria-hidden="true"></i>
                                </button>
                                <div class="bsv-sim-collapse" :class="{ 'is-open': openBmr }">
                                    <div class="bsv-sim-collapse-inner">
                                        <div class="px-3 pb-3 pt-2 border-top small bsv-body-ink d-grid gap-2 bsv-tabular">
                                            <div>
                                                <strong>BMR (năng lượng duy trì cơ thể khi nghỉ — Mifflin-St Jeor):</strong>
                                                Nam = 10 × cân nặng (kg) + 6,25 × chiều cao (cm) − 5 × tuổi + 5; Nữ thay +5 bằng −161.
                                            </div>
                                            <div>
                                                <strong>TDEE (tổng năng lượng tiêu hao cả ngày):</strong>
                                                BMR × hệ số vận động (Ít vận động 1,2 · Nhẹ 1,375 · Vừa 1,55 · Nhiều 1,725).
                                            </div>
                                            <div>
                                                <strong>Điều chỉnh mục tiêu ngày:</strong>
                                                Giảm cân bớt 400 kcal (giữ sàn an toàn tối thiểu 1.500 kcal với nam và 1.200 kcal với nữ; tự khóa mục tiêu giảm cân nếu BMI dưới 18,5), Giữ dáng giữ nguyên, Tăng cơ cộng thêm 250 kcal.
                                            </div>
                                            <div>
                                                <strong>Tỷ lệ cho bữa sáng:</strong>
                                                Giảm cân 25%, Giữ dáng 27%, Tăng cơ 30% năng lượng cả ngày; phân bổ chuẩn 20% Đạm · 55% Tinh bột · 25% Chất béo.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Accordion 2: Trọng số trừ điểm (thang 0–100) -->
                            <div class="bsv-about-accordion">
                                <button
                                    type="button"
                                    class="bsv-about-accordion-btn"
                                    :aria-expanded="openScore"
                                    @click="openScore = !openScore"
                                >
                                    <span>Xem chi tiết trọng số trừ điểm (thang 0–100)</span>
                                    <i class="fa-solid fa-chevron-down bsv-about-chev" :class="{ 'is-open': openScore }" aria-hidden="true"></i>
                                </button>
                                <div class="bsv-sim-collapse" :class="{ 'is-open': openScore }">
                                    <div class="bsv-sim-collapse-inner">
                                        <div class="px-3 pb-3 pt-2 border-top small bsv-body-ink d-grid gap-1 bsv-tabular">
                                            <div>Điểm bắt đầu từ <strong>100</strong> và trừ dần theo 5 nhóm sau:</div>
                                            <div>• <strong>Đường tự do vượt mức gợi ý:</strong> trừ tối đa 25 điểm</div>
                                            <div>• <strong>Năng lượng lệch mục tiêu (quá cao hoặc dưới 70%):</strong> trừ tối đa 25 điểm</div>
                                            <div>• <strong>Natri (muối) vượt mức gợi ý:</strong> trừ tối đa 20 điểm</div>
                                            <div>• <strong>Thiếu chất đạm (dưới 75% mục tiêu):</strong> trừ tối đa 15 điểm</div>
                                            <div>• <strong>Bữa ăn mất cân đối (tinh bột chiếm hơn 70% năng lượng hoặc chất béo vượt quá 120% mức gợi ý):</strong> trừ 15 điểm</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- TẦNG 4: BẢN ĐỒ 11 CHIP DỊ ỨNG & 3 TÌNH TRẠNG SỨC KHỎE (7 : 5)   -->
        <!-- =============================================================== -->
        <section id="sec-safety" class="bsv-about-anchor mb-5" data-reveal-section>
            <div class="row g-4 align-items-stretch">
                <!-- Trái (7 cột): Bản đồ 11 Chip dị ứng tương tác -->
                <div class="col-lg-7 d-flex flex-column">
                    <div class="bsv-surface-card h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-4">
                        <div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <h2 class="h5 fw-semibold bsv-ink mb-0">11 nhóm dị ứng &amp; không dung nạp</h2>
                                <span class="bsv-serving-caption">Bấm 1 nhóm để xem món hay chứa</span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-3 bsv-serving-caption mb-3">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="bsv-allergen-dot is-allergy" aria-hidden="true"></span>Dị ứng thực phẩm
                                </span>
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span class="bsv-allergen-dot is-intolerance" aria-hidden="true"></span>Không dung nạp
                                </span>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <template x-for="al in allergenItems" :key="al.code">
                                    <button
                                        type="button"
                                        class="bsv-about-allergy-chip"
                                        :class="{ 'is-active': activeAllergenCode === al.code }"
                                        @click="selectAllergen(al.code)"
                                    >
                                        <span
                                            class="bsv-allergen-dot"
                                            :class="al.kind === 'intolerance' ? 'is-intolerance' : 'is-allergy'"
                                            aria-hidden="true"
                                        ></span>
                                        <span x-text="al.shortLabel"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <template x-if="activeAllergen">
                            <div class="bsv-parchment-panel p-3 bsv-about-panel-in">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                    <strong class="small bsv-ink" x-text="activeAllergen.fullLabel"></strong>
                                    <span
                                        class="badge"
                                        :class="activeAllergen.kind === 'intolerance' ? 'badge-nutri-neutral' : 'badge-nutri-danger'"
                                        x-text="activeAllergen.kindLabel"
                                    ></span>
                                </div>
                                <div class="small bsv-body-ink mb-1">
                                    <strong>Thường gặp ở:</strong> <span x-text="activeAllergen.note"></span>
                                </div>
                                <div class="bsv-serving-caption">
                                    <strong>Mẹo ngoài quán:</strong> <span x-text="activeAllergen.ask"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Phải (5 cột): 3 tình trạng sức khỏe & Cụm CTA -->
                <div class="col-lg-5 d-flex flex-column">
                    <div class="bsv-surface-card h-100 p-3 p-sm-4 d-flex flex-column justify-content-between gap-4">
                        <div>
                            <h2 class="h5 fw-semibold bsv-ink mb-3">3 tình trạng sức khỏe hỗ trợ</h2>
                            <div class="d-grid gap-2 mb-3">
                                <?php foreach ($conditionList as $cCode => $cLabel): ?>
                                    <div class="bsv-parchment-panel p-3 small">
                                        <div class="fw-semibold bsv-ink mb-1">
                                            <i class="fa-solid fa-heart-pulse bsv-accent-ink me-2" aria-hidden="true"></i>
                                            <?= e((string)$cLabel) ?>
                                        </div>
                                        <?php if (isset($conditionDetails[(string)$cCode])): ?>
                                            <div class="bsv-serving-caption"><?= e($conditionDetails[(string)$cCode]) ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="bsv-serving-caption mb-0">
                                <strong class="bsv-ink">Chưa hỗ trợ:</strong> Mỡ máu và gout do thiếu dữ liệu chuyên sâu cho món đường phố Việt.
                            </p>
                        </div>

                        <div class="d-grid gap-2 pt-3 border-top">
                            <a href="<?= e(url('/calculator')) ?>" class="btn btn-warning btn-sm fw-semibold min-touch d-inline-flex align-items-center justify-content-center gap-2">
                                <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                                <span>Tính mục tiêu bữa sáng cá nhân</span>
                            </a>
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="<?= e(url('/privacy')) ?>" class="btn btn-outline-secondary btn-sm w-100 min-touch d-inline-flex align-items-center justify-content-center gap-1">
                                        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                        <span>Quyền riêng tư</span>
                                    </a>
                                </div>
                                <?php if ($reportHref !== ''): ?>
                                    <div class="col-6">
                                        <a
                                            href="<?= e($reportHref) ?>"
                                            <?= $isMailto ? '' : 'target="_blank" rel="noopener noreferrer"' ?>
                                            class="btn btn-outline-warning btn-sm w-100 min-touch d-inline-flex align-items-center justify-content-center gap-1"
                                        >
                                            <i class="fa-solid fa-flag" aria-hidden="true"></i>
                                            <span>Báo sai số</span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- TẦNG 5: MINH BẠCH & MIỄN TRỪ Y TẾ (LƯỚI 2×2 DỄ QUÉT)           -->
        <!-- =============================================================== -->
        <section
            id="aboutMedicalDisclaimer"
            class="bsv-about-anchor bsv-surface-card p-3 p-sm-4"
            role="note"
            data-reveal-section
        >
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h5 fw-semibold bsv-ink mb-0">Minh bạch &amp; Miễn trừ y tế</h2>
                <span class="badge badge-nutri-warn">Phi lợi nhuận · Xử lý trên máy của bạn</span>
            </div>
            <div class="row g-3 align-items-stretch small">
                <div class="col-sm-6">
                    <div class="bsv-disclaimer-tile">
                        <div class="fw-semibold bsv-ink mb-1">Không có bác sĩ thẩm định từng quán</div>
                        <p class="bsv-serving-caption mb-0">Số liệu được đối chiếu từ bảng dinh dưỡng chuẩn công khai, không có chuyên gia lâm sàng trực tiếp đo tại từng hàng quán.</p>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bsv-disclaimer-tile">
                        <div class="fw-semibold bsv-ink mb-1">Chỉ mang tính tham khảo hằng ngày</div>
                        <p class="bsv-serving-caption mb-0">Các con số và giải thích dinh dưỡng giúp bạn dễ chọn món hơn, không thay thế chẩn đoán hay phác đồ điều trị y khoa.</p>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bsv-disclaimer-tile">
                        <div class="fw-semibold bsv-ink mb-1">Dành cho người từ 18 tuổi trở lên</div>
                        <p class="bsv-serving-caption mb-0">Không áp dụng cho phụ nữ đang mang thai hoặc cho con bú, người mắc bệnh thận, tim mạch nặng hay rối loạn ăn uống.</p>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bsv-disclaimer-tile">
                        <div class="fw-semibold bsv-ink mb-1">Lưu ý lây nhiễm chéo ngoài quán</div>
                        <p class="bsv-serving-caption mb-0">Quán ăn có thể dùng chung nồi nước dùng, dầu chiên hoặc dụng cụ chế biến — hãy luôn hỏi trực tiếp người bán nếu bạn bị dị ứng.</p>
                    </div>
                </div>
            </div>
        </section>

    </div>
</div>
