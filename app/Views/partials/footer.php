<?php
declare(strict_types=1);
$reportUrl = reportErrorUrl();
$isMailto = str_starts_with($reportUrl, 'mailto:');
$footerTopMargin = (($activeNav ?? '') === 'home') ? 'mt-0' : 'mt-5';
?>
<footer class="bsv-footer <?= e($footerTopMargin) ?> py-4 py-lg-5">
    <div class="container">
        <!-- Tuyên bố miễn trừ trách nhiệm y tế & an toàn dị ứng (SPEC §2 #2/#7 & DESIGN.md) -->
        <div class="bsv-disclaimer-card p-3 p-md-4 small mb-4" role="note" aria-label="Miễn trừ trách nhiệm y tế và dị ứng">
            <div class="d-flex align-items-start gap-3">
                <i class="fa-solid fa-shield-heart bsv-accent-ink fs-5 mt-1 flex-shrink-0" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold bsv-accent-ink mb-1">
                        Miễn trừ trách nhiệm y tế &amp; An toàn dị ứng
                    </div>
                    <p class="mb-2 bsv-body-ink">
                        Dự án cộng đồng phi lợi nhuận (<strong>0đ giao dịch online</strong>), phục vụ người trưởng thành từ <strong>18 tuổi trở lên</strong> và <strong>không có bác sĩ hay chuyên gia dinh dưỡng lâm sàng trực tiếp tham gia thẩm định</strong>.
                        Số liệu dinh dưỡng được tổng hợp và sao chiếu theo khẩu phần tham khảo từ <em>Bảng thành phần thực phẩm Việt Nam (Viện Dinh dưỡng Quốc gia)</em> kết hợp <em>USDA</em> bổ trợ; không thay thế chẩn đoán hay phác đồ điều trị y khoa.
                    </p>
                    <p class="mb-0 bsv-muted-ink">
                        <i class="fa-solid fa-triangle-exclamation bsv-accent-ink me-1" aria-hidden="true"></i>
                        <strong class="bsv-ink">Lưu ý dị ứng &amp; lây nhiễm chéo:</strong> Quán ăn có thể dùng chung dụng cụ chế biến, dầu chiên hoặc nồi nước dùng — hãy luôn hỏi trực tiếp người bán trước khi ăn nếu bạn có dị ứng hoặc không dung nạp thực phẩm.
                    </p>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 small bsv-muted-ink text-center text-md-start">
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2">
                <span>&copy; <?= date('Y') ?> <strong class="bsv-ink"><?= e((string)config('name', 'Bếp Sáng Việt')) ?></strong></span>
                <span class="bsv-accent-ink" aria-hidden="true">·</span>
                <span class="bsv-mono bsv-tabular">Mốc <?= e((string)config('stage', '1A')) ?></span>
                <span class="bsv-accent-ink" aria-hidden="true">·</span>
                <span class="bsv-mono bsv-tabular">Rules v<?= e((string)config('rules_version', '1.0')) ?></span>
            </div>

            <nav class="d-flex flex-wrap justify-content-center gap-3" aria-label="Liên kết chân trang">
                <?php if (isPageEnabled('about')): ?>
                    <a href="<?= e(url('/about')) ?>" class="bsv-footer-link min-touch d-inline-flex align-items-center px-1">
                        Minh bạch nguồn
                    </a>
                <?php endif; ?>
                <?php if (isPageEnabled('privacy')): ?>
                    <a href="<?= e(url('/privacy')) ?>" class="bsv-footer-link min-touch d-inline-flex align-items-center px-1">
                        Quyền riêng tư
                    </a>
                <?php endif; ?>
                <?php if ($reportUrl !== ''): ?>
                    <a
                        href="<?= e($reportUrl) ?>"
                        <?= $isMailto ? '' : 'target="_blank" rel="noopener noreferrer"' ?>
                        class="bsv-footer-link-accent min-touch d-inline-flex align-items-center px-1"
                    >
                        <i class="fa-solid fa-flag me-1" aria-hidden="true"></i>Báo sai số / dị ứng
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </div>
</footer>
