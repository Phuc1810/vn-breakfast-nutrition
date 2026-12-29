<?php
declare(strict_types=1);
$reportUrl = reportErrorUrl();
$isMailto = str_starts_with($reportUrl, 'mailto:');
?>
<footer class="border-top border-secondary mt-5 py-4 bg-black bg-opacity-25">
    <div class="container">
        <div class="alert alert-secondary bg-dark border-secondary text-light small mb-4">
            <div class="fw-semibold text-warning mb-1">
                <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>
                Miễn trừ trách nhiệm y tế &amp; An toàn dị ứng
            </div>
            <p class="mb-1">
                Dự án cộng đồng phi lợi nhuận (<strong>0đ giao dịch online</strong>), <strong>không có bác sĩ hay chuyên gia dinh dưỡng lâm sàng trực tiếp tham gia thẩm định</strong>.
                Số liệu dinh dưỡng được tổng hợp và sao chiếu theo khẩu phần tham khảo từ <em>Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)</em> và <em>USDA</em> bổ trợ; không thay thế chẩn đoán hay phác đồ y khoa.
            </p>
            <p class="mb-0 text-light opacity-75">
                <i class="fa-solid fa-triangle-exclamation text-warning me-1" aria-hidden="true"></i>
                Quán ăn có thể dùng chung dụng cụ chế biến — hãy hỏi trực tiếp người bán trước khi ăn nếu bạn có dị ứng thực phẩm.
            </p>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 small text-secondary text-center text-md-start">
            <div>
                &copy; <?= date('Y') ?> <strong class="text-warning"><?= e((string)config('name', 'Bếp Sáng Việt')) ?></strong> —
                Mốc <?= e((string)config('stage', '1A')) ?> · Rules v<?= e((string)config('rules_version', '1.0')) ?>
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <?php if (isPageEnabled('about')): ?>
                    <a href="<?= e(url('/about')) ?>" class="link-light link-opacity-75-hover text-decoration-none min-touch d-inline-flex align-items-center">Minh bạch nguồn</a>
                <?php endif; ?>
                <?php if (isPageEnabled('privacy')): ?>
                    <a href="<?= e(url('/privacy')) ?>" class="link-light link-opacity-75-hover text-decoration-none min-touch d-inline-flex align-items-center">Quyền riêng tư</a>
                <?php endif; ?>
                <?php if ($reportUrl !== ''): ?>
                    <a
                        href="<?= e($reportUrl) ?>"
                        <?= $isMailto ? '' : 'target="_blank" rel="noopener noreferrer"' ?>
                        class="link-warning text-decoration-none min-touch d-inline-flex align-items-center"
                    >
                        <i class="fa-solid fa-flag me-1" aria-hidden="true"></i>Báo sai số / dị ứng
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>
