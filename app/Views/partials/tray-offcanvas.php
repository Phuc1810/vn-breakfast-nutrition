<?php
declare(strict_types=1);
?>
<div
    class="offcanvas offcanvas-end text-bg-dark border-start border-secondary"
    tabindex="-1"
    id="breakfastTrayOffcanvas"
    aria-labelledby="breakfastTrayLabel"
    x-data
>
    <div class="offcanvas-header border-bottom border-secondary">
        <h5 class="offcanvas-title text-warning d-flex align-items-center gap-2" id="breakfastTrayLabel">
            <i class="fa-solid fa-utensils" aria-hidden="true"></i>
            <span>Khay Bữa Sáng</span>
            <span class="badge bg-warning text-dark small" x-text="$store.tray ? $store.tray.totalUnits : 0">0</span>
        </h5>
        <button type="button" class="btn-close btn-close-white min-touch" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column justify-content-between gap-3">
        <!-- Thông báo toast (vượt giới hạn 5/15 hoặc tùy biến archived tự gỡ) -->
        <template x-if="$store.tray && $store.tray.toastMessage">
            <div
                class="alert py-2 px-3 small d-flex align-items-start justify-content-between gap-2 mb-0"
                :class="{
                    'alert-warning': $store.tray.toastLevel === 'warning',
                    'alert-success': $store.tray.toastLevel === 'success',
                    'alert-info': $store.tray.toastLevel !== 'warning' && $store.tray.toastLevel !== 'success'
                }"
                role="status"
            >
                <span x-text="$store.tray.toastMessage"></span>
                <button type="button" class="btn-close btn-sm flex-shrink-0" @click="$store.tray.dismissToast()" aria-label="Đóng thông báo"></button>
            </div>
        </template>

        <!-- Thanh Hoàn tác Smart Swap 1 chạm -->
        <template x-if="$store.tray && $store.tray.undoSnapshot">
            <div class="alert alert-secondary bg-black bg-opacity-50 border-warning text-light py-2 px-3 small d-flex align-items-center justify-content-between gap-2 mb-0">
                <span><i class="fa-solid fa-rotate-left text-warning me-1" aria-hidden="true"></i>Vừa tối ưu bằng Smart Swap</span>
                <button type="button" class="btn btn-outline-warning btn-sm py-1 px-2" @click="$store.tray.undoLastSwap()">Hoàn tác</button>
            </div>
        </template>

        <!-- Trạng thái Khay trống -->
        <div class="text-center text-secondary py-5 my-auto" x-show="!$store.tray || $store.tray.items.length === 0">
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

        <!-- Danh sách món trong Khay -->
        <div class="flex-grow-1 overflow-auto d-grid gap-2 align-content-start" x-show="$store.tray && $store.tray.items.length > 0" style="display: none;">
            <template x-for="item in ($store.tray ? $store.tray.enrichedItems : [])" :key="item.index + '-' + item.dish_id">
                <div class="card bg-black bg-opacity-50 border-secondary text-light">
                    <div class="card-body p-2">
                        <div class="d-flex gap-2 align-items-start">
                            <img
                                :src="item.image_src"
                                :alt="item.name_vi"
                                width="56"
                                height="56"
                                class="rounded object-fit-cover flex-shrink-0"
                                data-fallback-dish
                            >
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-start gap-1">
                                    <h6 class="mb-1 small fw-bold text-warning text-truncate" x-text="item.name_vi"></h6>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-link text-secondary p-0 px-1"
                                        @click="$store.tray.removeItem(item.index)"
                                        aria-label="Xóa món khỏi Khay"
                                        title="Xóa món"
                                    >
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <template x-if="item.isArchived">
                                    <span class="badge badge-nutri-warn small mb-1">
                                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                                        Món không còn khả dụng
                                    </span>
                                </template>

                                <template x-if="!item.isArchived && item.modifier_labels.length > 0">
                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                        <template x-for="(lbl, mIdx) in item.modifier_labels" :key="mIdx">
                                            <span class="badge bg-secondary bg-opacity-50 fw-normal" x-text="lbl"></span>
                                        </template>
                                    </div>
                                </template>

                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <div class="small text-secondary" x-show="!item.isArchived">
                                        <span x-text="item.totals.kcal + ' kcal'"></span> ·
                                        <span class="nutri-text-sugar" x-text="item.totals.free_sugar_g + 'g đường'"></span> ·
                                        <span class="nutri-text-sodium" x-text="item.totals.sodium_mg + 'mg Na'"></span>
                                    </div>
                                    <div class="btn-group btn-group-sm ms-auto" role="group" aria-label="Điều chỉnh số lượng">
                                        <button type="button" class="btn btn-outline-secondary min-touch py-0 px-2" @click="$store.tray.updateQty(item.index, -1)" aria-label="Giảm số lượng">−</button>
                                        <span class="btn btn-dark border-secondary disabled opacity-100 py-0 px-2 d-inline-flex align-items-center" x-text="item.qty"></span>
                                        <button type="button" class="btn btn-outline-secondary min-touch py-0 px-2" :disabled="item.isArchived" @click="$store.tray.updateQty(item.index, 1)" aria-label="Tăng số lượng">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Tóm tắt tổng 3 chỉ số chính & Nút điều hướng -->
        <div class="border-top border-secondary pt-3">
            <template x-if="$store.tray && $store.tray.analysis && !$store.tray.analysis.is_empty">
                <div class="mb-3">
                    <div class="row g-2 text-center small mb-2">
                        <div class="col-4">
                            <div class="p-2 rounded bg-black bg-opacity-50 border border-secondary">
                                <div class="text-secondary">Calo</div>
                                <div class="fw-bold text-light" x-text="$store.tray.analysis.totals.kcal + ' kcal'"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-black bg-opacity-50 border border-secondary">
                                <div class="text-secondary">Đường tự do</div>
                                <div class="fw-bold nutri-text-sugar" x-text="$store.tray.analysis.totals.free_sugar_g + ' g'"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-black bg-opacity-50 border border-secondary">
                                <div class="text-secondary">Natri</div>
                                <div class="fw-bold nutri-text-sodium" x-text="$store.tray.analysis.totals.sodium_mg + ' mg'"></div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-link btn-sm text-secondary text-decoration-none p-0" @click="$store.tray.clear()">
                            <i class="fa-solid fa-broom me-1" aria-hidden="true"></i>Xóa hết Khay
                        </button>
                    </div>
                </div>
            </template>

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
