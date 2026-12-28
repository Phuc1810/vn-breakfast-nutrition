<div class="offcanvas offcanvas-end text-bg-dark border-start border-secondary" tabindex="-1" id="breakfastTrayOffcanvas" aria-labelledby="breakfastTrayLabel">
    <div class="offcanvas-header border-bottom border-secondary">
        <h5 class="offcanvas-title text-warning" id="breakfastTrayLabel">
            <i class="fa-solid fa-utensils me-2"></i>Khay Bữa Sáng
        </h5>
        <button type="button" class="btn-close btn-close-white min-touch" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between">
        <div class="text-center text-secondary py-5">
            <i class="fa-solid fa-bowl-rice fa-2x mb-3 text-warning opacity-75"></i>
            <p class="mb-2">Khay bữa sáng của bạn đang trống.</p>
            <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-warning btn-sm">Khám phá từ điển món sáng</a>
        </div>
        <div class="border-top border-secondary pt-3">
            <a href="<?= e(url('/analysis')) ?>" class="btn btn-warning w-100 fw-semibold min-touch d-flex align-items-center justify-content-center">
                Phân tích &amp; Tối ưu bữa sáng
            </a>
        </div>
    </div>
</div>
