<?php
declare(strict_types=1);

$version = (string)($policyVersion ?? config('policy_version', '1.0'));
$currentStage = (string)($stage ?? config('stage', '1A'));
$reportHref = (string)($reportUrl ?? '');
?>
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 900px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <span class="badge bg-warning text-dark mb-2">
                    Chính sách Quyền riêng tư · Phiên bản <?= e($version) ?>
                </span>
                <h1 class="h2 fw-bold text-light mb-1">Chính sách Bảo vệ Dữ liệu Cá nhân</h1>
                <p class="text-secondary small mb-0">
                    Minh bạch phạm vi lưu trữ cho khách vãng lai (<code>Guest</code>) và lộ trình tuân thủ <strong>Luật Bảo vệ dữ liệu cá nhân 91/2025/QH15</strong> &amp; <strong>Nghị định 356/2025/NĐ-CP</strong>.
                </p>
            </div>
            <span class="badge bg-dark border border-secondary text-light px-3 py-2">
                Giai đoạn hiện tại: Mốc <?= e($currentStage) ?>
            </span>
        </div>

        <!-- 1. Khách vãng lai (Guest — 100% cục bộ ở Mốc 1A) -->
        <div class="card bg-black bg-opacity-50 border-success border-opacity-50 mb-4" id="privacyGuestScope">
            <div class="card-body">
                <h2 class="h5 fw-bold text-success mb-2">
                    <i class="fa-solid fa-laptop-medical me-2" aria-hidden="true"></i>
                    1. Với Khách vãng lai (Guest — Mốc 1A): 100% lưu cục bộ trên trình duyệt
                </h2>
                <p class="small text-light opacity-90 mb-2">
                    Ở Mốc 1A hiện tại, hệ thống <strong>chưa mở đăng ký tài khoản</strong>. Toàn bộ dữ liệu liên quan đến sức khỏe và lựa chọn cá nhân của bạn chỉ nằm ngay trên trình duyệt thiết bị bạn đang dùng:
                </p>
                <ul class="small text-secondary ps-3 mb-3 d-grid gap-1">
                    <li><code>localStorage['bsv_guest_profile']</code>: giới tính, năm sinh, chiều cao, cân nặng, mức vận động, mục tiêu, 3 nhóm bệnh nền nhẹ và 11 nhóm dị ứng/không dung nạp (nếu bạn nhập ở trang <em>Tính ngưỡng</em>).</li>
                    <li><code>localStorage['bsv_tray']</code>: các món ăn, tùy biến và trạng thái hoàn tác Smart Swap trong Khay bữa sáng.</li>
                    <li><code>sessionStorage['bsv_quick_filter']</code>: bộ lọc tạm từ Widget gợi ý 10 giây (tự xóa sau khi áp dụng hoặc đóng tab).</li>
                    <li><strong>Không gửi lên máy chủ &amp; không gắn lên URL:</strong> Mọi phép tính ngưỡng, lọc dị ứng, chấm điểm và gợi ý Smart Swap cho Guest đều chạy 100% bằng JavaScript cục bộ — tuyệt đối không truyền hồ sơ sức khỏe lên server hay qua query string URL (không lọt access log).</li>
                </ul>

                <!-- Nút Xóa toàn bộ dữ liệu cục bộ trên máy dùng chung (Chốt /grill-me #1) -->
                <div
                    id="privacyClearLocalBox"
                    class="p-3 rounded bg-dark border border-secondary"
                    x-data="{
                        confirming: false,
                        cleared: false,
                        clearLocalData() {
                            try {
                                localStorage.removeItem('bsv_guest_profile');
                                localStorage.removeItem('bsv_tray');
                            } catch (e) {}
                            try {
                                sessionStorage.removeItem('bsv_quick_filter');
                            } catch (e) {}
                            if (this.$store && this.$store.tray && typeof this.$store.tray.clear === 'function') {
                                this.$store.tray.clear();
                                try { localStorage.removeItem('bsv_tray'); } catch (e) {}
                            }
                            this.confirming = false;
                            this.cleared = true;
                        }
                    }"
                >
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div class="small">
                            <div class="fw-semibold text-light mb-1">
                                <i class="fa-solid fa-broom text-warning me-1" aria-hidden="true"></i>
                                Đang sử dụng máy tính công cộng hoặc thiết bị dùng chung?
                            </div>
                            <div class="text-secondary">
                                Xóa sạch <code>bsv_guest_profile</code>, <code>bsv_tray</code> và <code>bsv_quick_filter</code> khỏi trình duyệt này (giữ lại cache danh mục món ăn công khai để tải trang nhanh).
                            </div>
                        </div>

                        <div class="flex-shrink-0">
                            <button
                                type="button"
                                id="btnPrivacyClearLocal"
                                class="btn btn-outline-danger btn-sm min-touch px-3 fw-semibold"
                                x-show="!confirming"
                                @click="confirming = true; cleared = false"
                            >
                                <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i>
                                Xóa toàn bộ dữ liệu cục bộ trên máy này
                            </button>

                            <div class="d-flex flex-wrap gap-2" x-show="confirming" style="display: none;">
                                <button
                                    type="button"
                                    id="btnPrivacyClearLocalConfirm"
                                    class="btn btn-danger btn-sm min-touch px-3 fw-semibold"
                                    @click="clearLocalData()"
                                >
                                    Xác nhận xóa ngay
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm min-touch px-3"
                                    @click="confirming = false"
                                >
                                    Hủy
                                </button>
                            </div>
                        </div>
                    </div>

                    <div
                        id="privacyClearLocalSuccess"
                        class="alert alert-success py-2 px-3 small mt-3 mb-0"
                        role="status"
                        x-show="cleared"
                        style="display: none;"
                    >
                        <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>
                        Đã xóa sạch hồ sơ tạm, Khay bữa sáng và bộ lọc nhanh trên trình duyệt này.
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Khi mở Tài khoản miễn phí (Mốc 1B — Luật 91/2025/QH15 & NĐ 356/2025/NĐ-CP) -->
        <div class="card bg-black bg-opacity-50 border-secondary mb-4" id="privacyUserScope">
            <div class="card-body">
                <h2 class="h5 fw-bold text-warning mb-3">
                    <i class="fa-solid fa-scale-balanced me-2" aria-hidden="true"></i>
                    2. Nguyên tắc xử lý dữ liệu khi mở Tài khoản (Mốc 1B)
                </h2>
                <p class="small text-secondary mb-3">
                    Khi bước sang Mốc 1B (tùy chọn đăng ký tài khoản miễn phí để lưu nhật ký và đồng bộ nhiều thiết bị), hệ thống áp dụng đầy đủ tiêu chuẩn bảo vệ dữ liệu sức khỏe nhạy cảm theo <strong>Luật Bảo vệ dữ liệu cá nhân 91/2025/QH15</strong> và <strong>Nghị định 356/2025/NĐ-CP</strong>:
                </p>

                <div class="row g-3 small">
                    <div class="col-md-6">
                        <div class="p-3 rounded bg-dark bg-opacity-75 border border-secondary h-100">
                            <h3 class="h6 fw-bold text-light mb-2">Đồng ý tùy chọn (Opt-in) &amp; Tối giản dữ liệu</h3>
                            <ul class="text-secondary ps-3 mb-0 d-grid gap-1">
                                <li>Người dùng được hỏi đồng ý riêng bằng thao tác chủ động trước khi lưu dữ liệu sức khỏe nhạy cảm (bệnh nền, dị ứng, cảm giác sau ăn, ghi chú nhật ký) lên máy chủ.</li>
                                <li><strong>Từ chối vẫn dùng được bình thường:</strong> Nếu không đồng ý lưu dữ liệu sức khỏe lên server, bạn vẫn dùng đầy đủ Từ điển món, Khay bữa sáng và Nhật ký bữa ăn cơ bản (chỉ lưu món + 6 chỉ số).</li>
                                <li>Lưu nhật ký phiên bản đồng ý theo đúng <code>policy_version = <?= e($version) ?></code> để đối soát minh bạch.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 rounded bg-dark bg-opacity-75 border border-secondary h-100">
                            <h3 class="h6 fw-bold text-light mb-2">Toàn quyền kiểm soát của người dùng</h3>
                            <ul class="text-secondary ps-3 mb-0 d-grid gap-1">
                                <li><strong>Quyền xem &amp; xuất dữ liệu:</strong> Tự tải toàn bộ hồ sơ và lịch sử bữa sáng dưới định dạng JSON bất kỳ lúc nào.</li>
                                <li><strong>Quyền rút đồng ý tức thì:</strong> Rút đồng ý sẽ lập tức xóa sạch trường nhạy cảm trên hồ sơ và làm sạch 100% dữ liệu sức khỏe trên nhật ký cũ.</li>
                                <li><strong>Quyền xóa vĩnh viễn tài khoản:</strong> Xóa sạch dữ liệu trong cơ sở dữ liệu và ghi nhận sổ hủy (tombstone) để không làm dữ liệu sống lại khi khôi phục bản sao lưu.</li>
                                <li><strong>Phân quyền nội bộ nghiêm ngặt:</strong> Quản trị viên (Admin) tuyệt đối không có màn hình hay quyền xem dữ liệu sức khỏe và nhật ký cá nhân của người dùng.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Cookie kỹ thuật & Liên hệ -->
        <div class="card bg-black bg-opacity-50 border-secondary mb-4">
            <div class="card-body small text-secondary">
                <h2 class="h6 fw-bold text-light mb-2">3. Cookie kỹ thuật &amp; Kênh liên hệ về quyền riêng tư</h2>
                <p class="mb-2">
                    Hệ thống không sử dụng cookie quảng cáo hay theo dõi hành vi bên thứ ba. Phiên làm việc (session cookie <code>HttpOnly</code>, <code>SameSite=Lax</code>) chỉ phục vụ bảo vệ chống giả mạo CSRF và đăng nhập khi Mốc 1B được kích hoạt.
                </p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="<?= e(url('/about')) ?>" class="btn btn-outline-light btn-sm min-touch d-inline-flex align-items-center gap-2 px-3">
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                        <span>Xem Minh bạch phương pháp tính</span>
                    </a>
                    <?php if ($reportHref !== ''): ?>
                        <a href="<?= e($reportHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center gap-2 px-3">
                            <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                            <span>Gửi phản hồi / yêu cầu quyền riêng tư</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
