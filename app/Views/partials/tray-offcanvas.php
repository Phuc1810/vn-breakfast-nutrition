<?php
declare(strict_types=1);
?>
<div class="offcanvas offcanvas-end text-bg-dark border-start border-secondary" tabindex="-1" id="breakfastTrayOffcanvas" aria-labelledby="breakfastTrayLabel">
    <div class="offcanvas-header border-bottom border-secondary">
        <h5 class="offcanvas-title text-warning" id="breakfastTrayLabel">
            <i class="fa-solid fa-utensils me-2" aria-hidden="true"></i>Khay Bữa Sáng
        </h5>
        <button type="button" class="btn-close btn-close-white min-touch" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between">
        <div class="text-center text-secondary py-5">
            <i class="fa-solid fa-bowl-rice fa-2x mb-3 text-warning opacity-75" aria-hidden="true"></i>
            <p class="mb-2">Khay bữa sáng của bạn đang trống.</p>
            <?php if (isPageEnabled('menus')): ?>
                <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center px-3">
                    Khám phá từ điển món sáng
                </a>
            <?php else: ?>
                <p class="small text-secondary mb-0">
                    Từ điển món sáng đang được hoàn thiện ở bước tiếp theo của Mốc 1A.
                </p>
            <?php endif; ?>
        </div>
        <div class="border-top border-secondary pt-3">
            <?php if (isPageEnabled('analysis')): ?>
                <a href="<?= e(url('/analysis')) ?>" class="btn btn-warning w-100 fw-semibold min-touch d-flex align-items-center justify-content-center">
                    Phân tích &amp; Tối ưu bữa sáng
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-outline-secondary w-100 min-touch" disabled>
                    Phân tích bữa sáng (Sắp mở)
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
