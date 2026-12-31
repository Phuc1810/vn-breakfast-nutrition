<?php
declare(strict_types=1);
$activeNav = $activeNav ?? '';
$hasAdaptiveHeroHeader = !empty($useAdaptiveHeader) || ($activeNav === 'home');
?>
<header
    id="mainSiteHeader"
    class="bsv-header sticky-top<?= $hasAdaptiveHeroHeader ? ' bsv-header-over-hero' : '' ?>"
    <?= $hasAdaptiveHeroHeader ? 'data-adaptive-header="1"' : '' ?>
>
    <nav class="navbar navbar-expand-lg navbar-light container py-2" aria-label="Điều hướng chính">
        <!-- Cụm 1 (Trái): Dấu ấn Terracotta Seal + Wordmark -->
        <a class="navbar-brand bsv-brand d-flex align-items-center gap-2 min-touch me-0" href="<?= e(url('/')) ?>">
            <span class="bsv-brand-mark" aria-hidden="true">
                <i class="fa-solid fa-bowl-food"></i>
            </span>
            <span class="bsv-brand-text"><?= e((string)config('name', 'Bếp Sáng Việt')) ?></span>
        </a>

        <!-- Cụm 3 (Phải): Khay bữa sáng + Tài khoản (chỉ bật từ Mốc 1B) + Toggler mobile -->
        <div class="d-flex align-items-center gap-2 order-lg-3">
            <button
                type="button"
                class="btn btn-outline-warning btn-sm min-touch bsv-header-tray-btn d-inline-flex align-items-center gap-2 px-3 fw-semibold"
                data-bs-toggle="offcanvas"
                data-bs-target="#breakfastTrayOffcanvas"
                aria-controls="breakfastTrayOffcanvas"
                aria-label="Mở Khay Bữa Sáng"
            >
                <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                <span class="d-none d-sm-inline">Khay sáng</span>
                <span
                    class="badge rounded-pill bsv-tray-count-pill bsv-tabular px-2"
                    id="trayCountBadge"
                    x-data
                    x-text="$store.tray ? $store.tray.totalUnits : 0"
                >0</span>
            </button>

            <?php if (isStageEnabled('1B') && isPageEnabled('auth')): ?>
                <a href="<?= e(url('/auth')) ?>" class="btn btn-warning btn-sm min-touch d-inline-flex align-items-center gap-1 px-3 fw-semibold">
                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                    <span class="d-none d-sm-inline">Tài khoản</span>
                </a>
            <?php endif; ?>

            <button
                class="navbar-toggler min-touch bsv-nav-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Mở menu điều hướng"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <!-- Cụm 2 (Giữa): Đúng 5 trang Mốc 1A (ẩn hoàn toàn GĐ 2/3) -->
        <div class="collapse navbar-collapse order-lg-2 justify-content-center" id="mainNavbar">
            <ul class="navbar-nav nav-main-list my-2 my-lg-0">
                <li class="nav-item">
                    <a
                        class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'home' ? 'active' : '' ?>"
                        href="<?= e(url('/')) ?>"
                        <?= $activeNav === 'home' ? 'aria-current="page"' : '' ?>
                    >Trang chủ</a>
                </li>

                <?php if (isPageEnabled('calculator')): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'calculator' ? 'active' : '' ?>"
                            href="<?= e(url('/calculator')) ?>"
                            <?= $activeNav === 'calculator' ? 'aria-current="page"' : '' ?>
                        >Tính ngưỡng</a>
                    </li>
                <?php endif; ?>

                <?php if (isPageEnabled('menus')): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'menus' ? 'active' : '' ?>"
                            href="<?= e(url('/menus')) ?>"
                            <?= $activeNav === 'menus' ? 'aria-current="page"' : '' ?>
                        >Từ điển món</a>
                    </li>
                <?php endif; ?>

                <?php if (isPageEnabled('analysis')): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'analysis' ? 'active' : '' ?>"
                            href="<?= e(url('/analysis')) ?>"
                            <?= $activeNav === 'analysis' ? 'aria-current="page"' : '' ?>
                        >Phân tích</a>
                    </li>
                <?php endif; ?>

                <?php if (isStageEnabled('2') && isPageEnabled('compare')): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'compare' ? 'active' : '' ?>"
                            href="<?= e(url('/compare')) ?>"
                            <?= $activeNav === 'compare' ? 'aria-current="page"' : '' ?>
                        >So sánh</a>
                    </li>
                <?php endif; ?>

                <?php if (isStageEnabled('2') && isPageEnabled('gallery')): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'gallery' ? 'active' : '' ?>"
                            href="<?= e(url('/gallery')) ?>"
                            <?= $activeNav === 'gallery' ? 'aria-current="page"' : '' ?>
                        >Thư viện</a>
                    </li>
                <?php endif; ?>

                <?php if (isStageEnabled('3') && isPageEnabled('knowledge')): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'knowledge' ? 'active' : '' ?>"
                            href="<?= e(url('/knowledge')) ?>"
                            <?= $activeNav === 'knowledge' ? 'aria-current="page"' : '' ?>
                        >Kiến thức</a>
                    </li>
                <?php endif; ?>

                <?php if (isPageEnabled('about')): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link bsv-nav-link min-touch d-flex align-items-center <?= $activeNav === 'about' ? 'active' : '' ?>"
                            href="<?= e(url('/about')) ?>"
                            <?= $activeNav === 'about' ? 'aria-current="page"' : '' ?>
                        >Giới thiệu</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>
