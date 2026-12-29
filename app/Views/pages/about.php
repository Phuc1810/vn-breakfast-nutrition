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
?>
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 960px;">
        <div class="mb-4">
            <span class="badge bg-warning text-dark mb-2">Minh bạch khoa học &amp; Nguồn dữ liệu</span>
            <h1 class="h2 fw-bold text-light mb-2">Giới thiệu &amp; Phương pháp tính Dinh dưỡng</h1>
            <p class="text-secondary mb-0">
                <strong class="text-light"><?= e((string)config('name', 'Bếp Sáng Việt')) ?></strong> là công cụ cộng đồng phi lợi nhuận (0đ giao dịch online) giúp người Việt trưởng thành từ <strong>18 tuổi trở lên</strong> ước lượng 6 chỉ số dinh dưỡng, tùy biến khẩu vị thực tế và kiểm soát rủi ro bữa sáng hằng ngày.
            </p>
        </div>

        <!-- 1. Tuyên bố Miễn trừ Y tế & Không có Chuyên gia Nội bộ -->
        <div class="alert alert-warning border-warning bg-warning bg-opacity-10 text-light mb-4" role="note" id="aboutMedicalDisclaimer">
            <h2 class="h5 fw-bold text-warning mb-2">
                <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>
                Tuyên bố Miễn trừ Y tế &amp; Phạm vi Dự án
            </h2>
            <ul class="small mb-0 ps-3 d-grid gap-1">
                <li><strong>Không có chuyên gia dinh dưỡng nội bộ:</strong> Dự án không có bác sĩ hay chuyên gia dinh dưỡng lâm sàng trực tiếp tham gia thẩm định từng món ăn; toàn bộ số liệu được sao chiếu minh bạch từ tài liệu chuẩn công khai.</li>
                <li><strong>Không thay thế tư vấn y tế:</strong> Các con số và cảnh báo chỉ mang tính ước lượng tham khảo, không phải chẩn đoán hay phác đồ điều trị.</li>
                <li><strong>Nhóm không thuộc phạm vi hỗ trợ:</strong> Công cụ <strong>không áp dụng</strong> cho người dưới 18 tuổi, phụ nữ mang thai hoặc cho con bú, người mắc bệnh thận/tim mạch nặng hoặc rối loạn ăn uống.</li>
                <li><strong>Cảnh báo dị ứng &amp; lây nhiễm chéo:</strong> Quán ăn có thể dùng chung dụng cụ, dầu chiên hoặc nồi nước dùng — người dị ứng thực phẩm cần luôn hỏi trực tiếp người bán trước khi ăn.</li>
            </ul>
        </div>

        <!-- 2. Nguồn sao chiếu dữ liệu & Phương pháp ước lượng free_sugar_g -->
        <div class="card bg-black bg-opacity-50 border-secondary mb-4" id="aboutDataSources">
            <div class="card-body">
                <h2 class="h5 fw-bold text-warning mb-3">1. Nguồn sao chiếu dữ liệu &amp; Cách ước lượng Đường tự do</h2>
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <div class="p-3 rounded bg-dark bg-opacity-75 border border-secondary h-100">
                            <h3 class="h6 fw-bold text-light mb-2">
                                <i class="fa-solid fa-book-medical text-warning me-2" aria-hidden="true"></i>
                                Nguồn tham chiếu dinh dưỡng
                            </h3>
                            <p class="text-secondary mb-2">
                                Số liệu thành phần món ăn được tổng hợp và đối chiếu theo định lượng gram nguyên liệu từng món từ:
                            </p>
                            <ul class="text-light ps-3 mb-0">
                                <li><em>Bảng thành phần thực phẩm Việt Nam</em> — <strong>Viện Dinh dưỡng Quốc gia</strong>.</li>
                                <li><em>USDA FoodData Central</em> cho các nguyên liệu/món mở rộng chưa có trong bảng nội địa.</li>
                                <li>Nhãn dinh dưỡng công bố tiêu chuẩn đối với sữa đặc, sữa đóng hộp và gia vị đóng gói.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded bg-dark bg-opacity-75 border border-secondary h-100">
                            <h3 class="h6 fw-bold text-light mb-2">
                                <i class="fa-solid fa-cubes-stacked nutri-text-sugar me-2" aria-hidden="true"></i>
                                Phương pháp ước lượng <code>free_sugar_g</code>
                            </h3>
                            <p class="text-secondary mb-2">
                                <strong>Đường tự do (free sugar)</strong> là tổng lượng đường đơn/đường đôi bổ sung trong quá trình chế biến (đường cát, đường phèn, sữa đặc có đường, mật ong, nước cốt/siro ngọt, sốt chấm ngọt).
                            </p>
                            <p class="text-secondary mb-0">
                                Chỉ số này <strong>không tính</strong> đường tự nhiên nằm trong trái cây nguyên quả hoặc lactose tự nhiên của sữa tươi không đường; các mức tùy biến như <em>"Ít đường"</em>, <em>"Không sữa đặc"</em> sẽ trừ trực tiếp theo định lượng thực tế của từng món.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Công thức chuẩn §4.1 (BMR, TDEE, Ngưỡng bữa sáng & Điểm Cân Bằng) -->
        <div class="card bg-black bg-opacity-50 border-secondary mb-4" id="aboutFormulas">
            <div class="card-body">
                <h2 class="h5 fw-bold text-warning mb-3">2. Công thức tính ngưỡng bữa sáng &amp; Điểm Cân Bằng (Quy tắc v<?= e((string)($rules['rules_version'] ?? '1.0')) ?>)</h2>

                <div class="row g-3 small mb-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded bg-dark bg-opacity-75 border border-secondary h-100">
                            <h3 class="h6 fw-bold text-light mb-2">Tính BMR (Mifflin-St Jeor) &amp; TDEE</h3>
                            <ul class="text-secondary ps-3 mb-0 d-grid gap-1">
                                <li><strong>Nam:</strong> <code>BMR = 10 × cân_nặng(kg) + 6.25 × chiều_cao(cm) − 5 × tuổi + 5</code></li>
                                <li><strong>Nữ:</strong> <code>BMR = 10 × cân_nặng(kg) + 6.25 × chiều_cao(cm) − 5 × tuổi − 161</code></li>
                                <li><strong>TDEE:</strong> <code>BMR × hệ số vận động</code> (4 mức: Ít <code>1.2</code>, Nhẹ <code>1.375</code>, Vừa <code>1.55</code>, Nhiều <code>1.725</code>).</li>
                                <li><strong>Điều chỉnh mục tiêu ngày:</strong> Giảm cân <code>−400 kcal</code> (sàn an toàn <code>1500</code> nam / <code>1200</code> nữ; tự khóa Giảm cân nếu <code>BMI &lt; 18.5</code>), Giữ dáng <code>0</code>, Tăng cơ <code>+250 kcal</code>.</li>
                                <li><strong>Tỉ lệ bữa sáng:</strong> Giảm cân <code>25%</code>, Giữ dáng <code>27%</code>, Tăng cơ <code>30%</code> năng lượng ngày; phân bổ Macro chuẩn <code>20% Đạm · 55% Carb · 25% Chất béo</code>.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 rounded bg-dark bg-opacity-75 border border-secondary h-100">
                            <h3 class="h6 fw-bold text-light mb-2">Bảng ngưỡng mặc định 1 bữa sáng</h3>
                            <p class="text-secondary mb-2">Áp dụng tự động cho khách vãng lai chưa nhập thông số cá nhân:</p>
                            <div class="table-responsive">
                                <table class="table table-dark table-sm table-bordered border-secondary mb-0">
                                    <thead>
                                        <tr>
                                            <th>Chỉ số</th>
                                            <th class="text-end">Ngưỡng mặc định</th>
                                            <th>Điều chỉnh bệnh nền</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>Năng lượng (Calo)</td>
                                            <td class="text-end fw-semibold"><?= e((string)$defaults['target_kcal']) ?> kcal</td>
                                            <td class="text-secondary">Theo hồ sơ cá nhân</td>
                                        </tr>
                                        <tr>
                                            <td>Chất đạm (Protein)</td>
                                            <td class="text-end fw-semibold"><?= e((string)$defaults['target_protein_g']) ?> g</td>
                                            <td class="text-secondary">20% năng lượng sáng</td>
                                        </tr>
                                        <tr>
                                            <td>Tinh bột (Carb)</td>
                                            <td class="text-end fw-semibold"><?= e((string)$defaults['target_carb_g']) ?> g</td>
                                            <td class="text-secondary">55% năng lượng sáng</td>
                                        </tr>
                                        <tr>
                                            <td>Chất béo (Fat)</td>
                                            <td class="text-end fw-semibold"><?= e((string)$defaults['target_fat_g']) ?> g</td>
                                            <td class="text-secondary">25% năng lượng sáng</td>
                                        </tr>
                                        <tr>
                                            <td>Đường tự do (Trần)</td>
                                            <td class="text-end fw-semibold nutri-text-sugar"><?= e((string)$defaults['max_free_sugar_g']) ?> g</td>
                                            <td class="text-warning">6 g nếu Tiền tiểu đường</td>
                                        </tr>
                                        <tr>
                                            <td>Natri / Muối (Trần)</td>
                                            <td class="text-end fw-semibold nutri-text-sodium"><?= e((string)$defaults['max_sodium_mg']) ?> mg</td>
                                            <td class="text-warning">500 mg nếu Cao huyết áp</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded bg-dark bg-opacity-75 border border-secondary small">
                    <h3 class="h6 fw-bold text-light mb-2">Thang Điểm Cân Bằng (0–100) &amp; Quy tắc Ưu tiên An toàn</h3>
                    <ul class="text-secondary ps-3 mb-0 d-grid gap-1">
                        <li><strong>Trọng số phạt:</strong> <code>Đường tự do (25)</code> + <code>Calo (25)</code> + <code>Natri (20)</code> + <code>Thiếu Đạm (15)</code> + <code>Lệch Macro (15)</code>. Bữa sáng quá ít năng lượng (<code>≤ 35%</code> mục tiêu Calo) bị giới hạn trần điểm để tránh nhầm nhịn đói là cân bằng tốt.</li>
                        <li><strong>Cảnh báo định lượng:</strong> Vượt <code>&gt; 100%</code> trần → <strong>Vàng</strong>; vượt <code>&gt; 150%</code> trần → <strong>Đỏ</strong>.</li>
                        <li><strong>Ưu tiên an toàn tuyệt đối:</strong> Khi Khay có món trùng chất dị ứng đã khai hoặc kích hoạt rủi ro Đỏ về bệnh nền (như uống cà phê lúc bụng rỗng khi đau dạ dày), <strong>Banner Đỏ luôn nằm trên cùng</strong> và tắt mọi lời khen cạnh điểm số.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Từ điển 11 nhóm Dị ứng & 3 nhóm Bệnh nền nhẹ -->
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card bg-black bg-opacity-50 border-secondary h-100">
                    <div class="card-body">
                        <h2 class="h5 fw-bold text-warning mb-3">3. 11 nhóm Dị ứng &amp; Không dung nạp hỗ trợ</h2>
                        <div class="table-responsive small">
                            <table class="table table-dark table-sm border-secondary mb-0">
                                <thead>
                                    <tr>
                                        <th>Nhóm</th>
                                        <th>Lưu ý trong món Việt</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allergenList as $code => $meta): ?>
                                        <tr>
                                            <td class="fw-semibold text-light"><?= e((string)($meta['label'] ?? $code)) ?></td>
                                            <td class="text-secondary"><?= e((string)($meta['note'] ?? '')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card bg-black bg-opacity-50 border-secondary h-100">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div>
                            <h2 class="h5 fw-bold text-warning mb-3">4. 3 nhóm Bệnh nền nhẹ hỗ trợ</h2>
                            <ul class="list-unstyled small d-grid gap-2 mb-3">
                                <?php foreach ($conditionList as $cCode => $cLabel): ?>
                                    <li class="p-2 rounded bg-dark bg-opacity-75 border border-secondary">
                                        <i class="fa-solid fa-heart-pulse text-warning me-2" aria-hidden="true"></i>
                                        <strong class="text-light"><?= e((string)$cLabel) ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="alert alert-secondary bg-dark border-secondary text-secondary small mb-0">
                                <i class="fa-solid fa-circle-info text-warning me-1" aria-hidden="true"></i>
                                <strong>Lưu ý phạm vi:</strong> Hiện hệ thống <strong>chưa hỗ trợ mỡ máu và gout</strong> do đòi hỏi dữ liệu purine &amp; chất béo bão hòa chuyên sâu chưa đầy đủ cho món đường phố Việt.
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="<?= e(url('/calculator')) ?>" class="btn btn-warning btn-sm fw-semibold min-touch d-flex align-items-center justify-content-center gap-2">
                                <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                                <span>Tính ngưỡng bữa sáng cá nhân</span>
                            </a>
                            <a href="<?= e(url('/privacy')) ?>" class="btn btn-outline-light btn-sm min-touch d-flex align-items-center justify-content-center gap-2">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                                <span>Xem Chính sách Quyền riêng tư</span>
                            </a>
                            <?php if ($reportHref !== ''): ?>
                                <a href="<?= e($reportHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-warning btn-sm min-touch d-flex align-items-center justify-content-center gap-2">
                                    <i class="fa-solid fa-flag" aria-hidden="true"></i>
                                    <span>Báo sai số dinh dưỡng / dị ứng</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
