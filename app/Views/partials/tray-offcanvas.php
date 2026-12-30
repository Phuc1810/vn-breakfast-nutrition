<?php
declare(strict_types=1);
?>
<div
    class="offcanvas offcanvas-end bsv-tray-offcanvas"
    tabindex="-1"
    id="breakfastTrayOffcanvas"
    aria-labelledby="breakfastTrayLabel"
    x-data
>
    <div class="offcanvas-header bsv-tray-header py-2 px-3">
        <h5 class="offcanvas-title bsv-ink fw-semibold d-flex align-items-center gap-2 mb-0" id="breakfastTrayLabel">
            <i class="fa-solid fa-utensils bsv-accent-ink" aria-hidden="true"></i>
            <span>Khay Bữa Sáng</span>
            <span class="badge rounded-pill bsv-tray-count-pill bsv-tabular px-2 small" x-text="$store.tray ? $store.tray.totalUnits : 0">0</span>
        </h5>
        <button type="button" class="btn-close min-touch" data-bs-dismiss="offcanvas" aria-label="Đóng Khay Bữa Sáng"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column justify-content-between gap-3 p-3">
        <!-- Thông báo toast (vượt giới hạn 5/15 hoặc tùy biến archived tự gỡ) -->
        <template x-if="$store.tray && $store.tray.toastMessage">
            <div
                class="alert py-2 px-3 small d-flex align-items-center justify-content-between gap-2 mb-0"
                :class="{
                    'alert-warning': $store.tray.toastLevel === 'warning',
                    'alert-success': $store.tray.toastLevel === 'success',
                    'alert-info': $store.tray.toastLevel !== 'warning' && $store.tray.toastLevel !== 'success'
                }"
                role="status"
            >
                <span x-text="$store.tray.toastMessage"></span>
                <button
                    type="button"
                    class="btn-close min-touch flex-shrink-0"
                    @click="$store.tray.dismissToast()"
                    aria-label="Đóng thông báo"
                ></button>
            </div>
        </template>

        <!-- Thanh Hoàn tác Smart Swap 1 chạm -->
        <template x-if="$store.tray && $store.tray.undoSnapshot">
            <div class="bsv-tray-item bsv-tray-undo p-2 px-3 small d-flex align-items-center justify-content-between gap-2 mb-0">
                <span class="bsv-ink"><i class="fa-solid fa-rotate-left bsv-accent-ink me-1" aria-hidden="true"></i>Vừa tối ưu bằng Smart Swap</span>
                <button
                    type="button"
                    class="btn btn-outline-warning btn-sm min-touch px-3 fw-semibold flex-shrink-0"
                    @click="$store.tray.undoLastSwap()"
                >Hoàn tác</button>
            </div>
        </template>

        <!-- Trạng thái Khay trống -->
        <div class="text-center bsv-muted-ink py-5 my-auto" x-show="!$store.tray || $store.tray.items.length === 0">
            <i class="fa-solid fa-bowl-rice fa-2x mb-3 bsv-accent-ink" aria-hidden="true"></i>
            <p class="bsv-ink mb-1 fw-semibold">Khay bữa sáng của bạn đang trống</p>
            <p class="small bsv-muted-ink mb-3">Chọn 1–2 món sáng để tính tổng 6 chỉ số và gợi ý Smart Swap.</p>
            <?php if (isPageEnabled('menus')): ?>
                <a href="<?= e(url('/menus')) ?>" class="btn btn-outline-warning btn-sm min-touch d-inline-flex align-items-center justify-content-center px-3 fw-semibold">
                    Khám phá từ điển món sáng
                </a>
            <?php else: ?>
                <p class="small bsv-muted-ink mb-0">
                    Từ điển món sáng đang được hoàn thiện ở bước tiếp theo của Mốc 1A.
                </p>
            <?php endif; ?>
        </div>

        <!-- Danh sách món trong Khay -->
        <div class="flex-grow-1 overflow-auto d-grid gap-2 align-content-start pe-1" x-show="$store.tray && $store.tray.items.length > 0" style="display: none;">
            <template x-for="item in ($store.tray ? $store.tray.enrichedItems : [])" :key="item.index + '-' + item.dish_id">
                <div class="bsv-tray-item p-2">
                    <div class="d-flex gap-2 align-items-start">
                        <img
                            :src="item.image_src"
                            :alt="item.name_vi"
                            width="56"
                            height="56"
                            class="bsv-tray-thumb object-fit-cover flex-shrink-0 mt-1"
                            data-fallback-dish
                        >
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-center gap-1">
                                <h6 class="mb-0 small fw-semibold bsv-ink text-truncate" x-text="item.name_vi"></h6>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-link bsv-muted-ink min-touch d-inline-flex align-items-center justify-content-center flex-shrink-0 p-0"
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
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <template x-for="(lbl, mIdx) in item.modifier_labels" :key="mIdx">
                                        <span class="badge bsv-modifier-chip fw-normal" x-text="lbl"></span>
                                    </template>
                                </div>
                            </template>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1">
                                <div class="small bsv-muted-ink bsv-tabular" x-show="!item.isArchived">
                                    <span class="bsv-ink fw-semibold" x-text="item.totals.kcal + ' kcal'"></span> ·
                                    <span class="nutri-text-sugar fw-semibold" x-text="item.totals.free_sugar_g + 'g đường'"></span> ·
                                    <span class="nutri-text-sodium fw-semibold" x-text="item.totals.sodium_mg + 'mg Na'"></span>
                                </div>
                                <div class="btn-group btn-group-sm ms-auto" role="group" aria-label="Điều chỉnh số lượng">
                                    <button
                                        type="button"
                                        class="btn bsv-qty-btn min-touch d-inline-flex align-items-center justify-content-center px-2"
                                        @click="$store.tray.updateQty(item.index, -1)"
                                        aria-label="Giảm số lượng"
                                    >−</button>
                                    <span
                                        class="btn bsv-tray-qty-val disabled opacity-100 bsv-tabular d-inline-flex align-items-center justify-content-center px-2"
                                        x-text="item.qty"
                                    ></span>
                                    <button
                                        type="button"
                                        class="btn bsv-qty-btn min-touch d-inline-flex align-items-center justify-content-center px-2"
                                        :disabled="item.isArchived"
                                        @click="$store.tray.updateQty(item.index, 1)"
                                        aria-label="Tăng số lượng"
                                    >+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Tóm tắt tổng 3 chỉ số chính & Nút điều hướng -->
        <div class="bsv-tray-footer pt-3">
            <template x-if="$store.tray && $store.tray.analysis && !$store.tray.analysis.is_empty">
                <div class="mb-2">
                    <div class="row g-2 text-center small mb-2">
                        <div class="col-4">
                            <div class="bsv-tray-summary-tile p-2">
                                <div class="bsv-metric-label">Calo</div>
                                <div class="fw-semibold bsv-ink bsv-tabular" x-text="$store.tray.analysis.totals.kcal + ' kcal'"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bsv-tray-summary-tile p-2">
                                <div class="bsv-metric-label">Đường tự do</div>
                                <div class="fw-semibold nutri-text-sugar bsv-tabular" x-text="$store.tray.analysis.totals.free_sugar_g + ' g'"></div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bsv-tray-summary-tile p-2">
                                <div class="bsv-metric-label">Natri</div>
                                <div class="fw-semibold nutri-text-sodium bsv-tabular" x-text="$store.tray.analysis.totals.sodium_mg + ' mg'"></div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button
                            type="button"
                            class="btn btn-link btn-sm bsv-muted-ink text-decoration-none min-touch d-inline-flex align-items-center px-2"
                            @click="$store.tray.clear()"
                        >
                            <i class="fa-solid fa-broom me-1" aria-hidden="true"></i>Xóa hết Khay
                        </button>
                    </div>
                </div>
            </template>

            <?php if (isPageEnabled('analysis')): ?>
                <a href="<?= e(url('/analysis')) ?>" class="btn btn-warning w-100 fw-semibold min-touch d-flex align-items-center justify-content-center gap-2">
                    <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
                    <span>Phân tích &amp; Tối ưu bữa sáng</span>
                </a>
            <?php else: ?>
                <button type="button" class="btn btn-outline-secondary w-100 min-touch" disabled>
                    Phân tích bữa sáng (Sắp mở)
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
