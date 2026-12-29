<?php
declare(strict_types=1);
/**
 * @var array<int, array<string, mixed>> $featuredDishes
 * @var bool $hasMenus
 * @var string $menusUrl
 */
$hasCalculator = isPageEnabled('calculator');
$hasMenus = $hasMenus ?? isPageEnabled('menus');
$menusUrl = $menusUrl ?? url('/menus');
$homeWidgetCfg = json_encode([
    'menusEnabled' => $hasMenus,
    'menusUrl'     => $menusUrl,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<section class="py-5 border-bottom border-secondary">
    <div class="container py-2">
        <div class="row align-items-start g-4">
            <div class="col-lg-6 pt-lg-2">
                <span class="badge bg-warning text-dark mb-3">Mốc 1A · 100% Miễn phí · Không cần đăng nhập</span>
                <h1 class="display-5 fw-bold mb-3">
                    Trợ Lý Dinh Dưỡng &amp; Kiểm Soát <span class="text-warning">Bữa Sáng Việt</span>
                </h1>
                <p class="lead text-light opacity-75 mb-4">
                    Tra cứu 6 chỉ số dinh dưỡng chuẩn Viện Dinh dưỡng Quốc gia, tùy biến khẩu vị thực tế (<em>ít bánh, không húp nước dùng, ít sữa đặc</em>) và tối ưu bữa sáng trong chưa tới 30 giây.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($hasCalculator): ?>
                        <a href="<?= e(url('/calculator')) ?>" class="btn btn-warning fw-semibold px-4 min-touch d-inline-flex align-items-center">
                            <i class="fa-solid fa-calculator me-2" aria-hidden="true"></i>Tính ngưỡng bữa sáng
                        </a>
                    <?php endif; ?>
                    <?php if ($hasMenus): ?>
                        <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-light px-4 min-touch d-inline-flex align-items-center">
                            <i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>Tra cứu món sáng
                        </a>
                    <?php else: ?>
                        <a href="<?= e(url('/about')) ?>" class="btn btn-outline-light px-4 min-touch d-inline-flex align-items-center">
                            <i class="fa-solid fa-circle-info me-2" aria-hidden="true"></i>Minh bạch nguồn dữ liệu
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- WIDGET GỢI Ý NHANH 10 GIÂY (G2 — KHÔNG GẮN TÌNH TRẠNG SỨC KHỎE LÊN URL QUERY) -->
            <div class="col-lg-6" x-data="homeQuickFilter(<?= e((string)$homeWidgetCfg) ?>)">
                <div class="card bg-black bg-opacity-50 border-warning">
                    <div class="card-body p-3 p-sm-4">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                            <h2 class="h5 text-warning fw-bold mb-0">
                                <i class="fa-solid fa-wand-magic-sparkles me-2" aria-hidden="true"></i>Gợi ý bữa sáng nhanh trong 10 giây
                            </h2>
                            <span class="badge bg-secondary small">Riêng tư 100%</span>
                        </div>

                        <div class="d-grid gap-3">
                            <!-- 1. Mục tiêu sáng -->
                            <div>
                                <div class="small text-secondary mb-2">1. Mục tiêu sáng nay của bạn?</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="goal === 'balanced' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="goal = 'balanced'"
                                    >Cân bằng</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="goal === 'high_protein' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="goal = 'high_protein'"
                                    >Giàu đạm</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="goal === 'low_sugar' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="goal = 'low_sugar'"
                                    >Ít đường / Tỉnh táo</button>
                                </div>
                            </div>

                            <!-- 2. Thời gian ăn -->
                            <div>
                                <div class="small text-secondary mb-2">2. Thời gian bạn đang có?</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="time === 'any' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="time = 'any'"
                                    >Thoải mái</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="time === 'fast' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="time = 'fast'"
                                    >Gấp (≤ 10 phút)</button>
                                </div>
                            </div>

                            <!-- 3. Tình trạng bụng -->
                            <div>
                                <div class="small text-secondary mb-2">3. Tình trạng bụng / dạ dày?</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="stomach === 'normal' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="stomach = 'normal'"
                                    >Bình thường</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="stomach === 'stomach' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="stomach = 'stomach'"
                                    >Êm dạ dày</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm min-touch"
                                        :class="stomach === 'light' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary text-light'"
                                        @click="stomach = 'light'"
                                    >Nhẹ bụng</button>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="btn btn-warning fw-semibold w-100 min-touch"
                                @click="submit()"
                            >
                                <i class="fa-solid fa-bolt me-2" aria-hidden="true"></i>Gợi ý ngay
                            </button>
                        </div>

                        <!-- Kết quả lọc tức thì ở 1A.4 (khi /menus chưa mở) -->
                        <template x-if="showPreview">
                            <div class="mt-3 pt-3 border-top border-secondary">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-semibold text-warning" x-text="previewExact ? 'Món khớp tiêu chí của bạn:' : 'Gợi ý gần nhất với tiêu chí:'"></span>
                                    <button type="button" class="btn btn-link btn-sm text-secondary p-0 text-decoration-none" @click="showPreview = false">Thu gọn</button>
                                </div>

                                <template x-if="previewDishes.length === 0">
                                    <p class="small text-secondary mb-0">Đang tải danh mục món ăn, vui lòng thử bấm lại sau giây lát.</p>
                                </template>

                                <div class="d-grid gap-2" x-show="previewDishes.length > 0">
                                    <template x-for="d in previewDishes" :key="d.id">
                                        <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded bg-dark border border-secondary">
                                            <div class="min-w-0">
                                                <div class="small fw-bold text-light text-truncate" x-text="d.name_vi"></div>
                                                <div class="text-secondary" style="font-size: 0.78rem;">
                                                    <span x-text="d.kcal + ' kcal'"></span> ·
                                                    <span class="nutri-text-protein" x-text="d.protein_g + 'g đạm'"></span> ·
                                                    <span class="nutri-text-sugar" x-text="d.free_sugar_g + 'g đường'"></span> ·
                                                    <span class="nutri-text-sodium" x-text="d.sodium_mg + 'mg Na'"></span>
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                class="btn btn-outline-warning btn-sm flex-shrink-0 min-touch px-2"
                                                @click="addSuggestedToTray(d.id)"
                                                x-text="addedDishId === d.id ? 'Đã thêm ✓' : '+ Khay'"
                                            ></button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3 GIÁ TRỊ CỐT LÕI -->
<section class="py-4 border-bottom border-secondary bg-black bg-opacity-25" data-reveal-section>
    <div class="container">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 rounded border border-secondary h-100 bg-dark bg-opacity-50">
                    <div class="text-warning fw-bold small mb-1"><i class="fa-solid fa-database me-2" aria-hidden="true"></i>Chuẩn Viện Dinh dưỡng</div>
                    <p class="small text-secondary mb-0">6 chỉ số rõ ràng (gồm Đường tự do &amp; Natri) kèm định lượng khẩu phần thực tế ngoài quán.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded border border-secondary h-100 bg-dark bg-opacity-50">
                    <div class="text-warning fw-bold small mb-1"><i class="fa-solid fa-sliders me-2" aria-hidden="true"></i>Tùy biến khẩu vị Việt</div>
                    <p class="small text-secondary mb-0">Cập nhật tức thì khi chọn ít bánh, không húp hết nước dùng, ít sữa đặc hoặc thêm trứng.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 rounded border border-secondary h-100 bg-dark bg-opacity-50">
                    <div class="text-warning fw-bold small mb-1"><i class="fa-solid fa-shield-halved me-2" aria-hidden="true"></i>Riêng tư &amp; An toàn dị ứng</div>
                    <p class="small text-secondary mb-0">Guest chạy 100% trên trình duyệt, cảnh báo tách biệt 11 nhóm dị ứng/không dung nạp &amp; 3 bệnh nền nhẹ.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LƯỚI 6 MÓN SÁNG TIÊU BIỂU (SSR SEO) -->
<section class="py-5" data-reveal-section x-data="{ addedId: null }">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Món sáng Việt tiêu biểu trong kho dữ liệu</h2>
                <p class="text-secondary small mb-0">Dữ liệu đọc trực tiếp từ MySQL · Đánh giá theo ngưỡng 1 bữa sáng</p>
            </div>
            <?php if ($hasCalculator): ?>
                <a href="<?= e(url('/calculator')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center px-3">
                    <i class="fa-solid fa-calculator me-2" aria-hidden="true"></i>Cá nhân hóa ngưỡng của bạn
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
                ?>
                <div class="col-md-6 col-lg-4 reveal-from-up <?= e($delayClass) ?>">
                    <div class="card h-100 bg-black bg-opacity-25 border-secondary text-light overflow-hidden">
                        <div class="dish-card-media">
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
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h3 class="h5 fw-bold mb-0 text-warning">
                                    <?php if ($dishDetailUrl !== ''): ?>
                                        <a href="<?= e($dishDetailUrl) ?>" class="link-warning text-decoration-none"><?= e((string)$dish['name_vi']) ?></a>
                                    <?php else: ?>
                                        <?= e((string)$dish['name_vi']) ?>
                                    <?php endif; ?>
                                </h3>
                                <span class="badge bg-secondary text-uppercase"><?= e((string)$dish['dish_type']) ?></span>
                            </div>
                            <p class="small text-secondary mb-3"><?= e((string)$dish['serving_desc']) ?></p>

                            <?php if (in_array('caffeine', is_array($dish['tags_json'] ?? null) ? $dish['tags_json'] : [], true)): ?>
                                <p class="small text-warning mb-2">
                                    <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>Nên dùng kèm món ăn nếu bạn đau dạ dày.
                                </p>
                            <?php endif; ?>

                            <div class="row g-2 small mt-auto pt-2 border-top border-secondary mb-3">
                                <div class="col-6">Calo: <strong><?= e(formatNumber((float)$dish['kcal'])) ?> kcal</strong></div>
                                <div class="col-6">Đạm: <strong class="nutri-text-protein"><?= e(formatNumber((float)$dish['protein_g'])) ?> g</strong></div>
                                <div class="col-6">Đường tự do: <strong class="nutri-text-sugar"><?= e(formatNumber((float)$dish['free_sugar_g'])) ?> g</strong></div>
                                <div class="col-6">Natri: <strong class="nutri-text-sodium"><?= e(formatNumber((int)$dish['sodium_mg'], 0)) ?> mg</strong></div>
                            </div>

                            <button
                                type="button"
                                class="btn btn-outline-warning btn-sm w-100 min-touch"
                                @click="if ($store.tray && $store.tray.addItem(<?= $dishId ?>, [], 1).ok) { addedId = <?= $dishId ?>; }"
                            >
                                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>
                                <span x-text="addedId === <?= $dishId ?> ? 'Đã thêm vào Khay sáng ✓' : 'Thêm vào Khay sáng'">Thêm vào Khay sáng</span>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
