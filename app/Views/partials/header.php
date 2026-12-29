<?php
declare(strict_types=1);
$activeNav = $activeNav ?? '';
?>
<header class="border-bottom border-secondary sticky-top bg-dark bg-opacity-95">
    <nav class="navbar navbar-expand-lg navbar-dark container py-2" aria-label="Điều hướng chính">
        <a class="navbar-brand fw-bold text-warning d-flex align-items-center gap-2 min-touch" href="<?= e(url('/')) ?>">
            <i class="fa-solid fa-bowl-food" aria-hidden="true"></i>
            <span><?= e((string)config('name', 'Bếp Sáng Việt')) ?></span>
        </a>

        <div class="d-flex align-items-center gap-2 order-lg-3">
            <button
                type="button"
                class="btn btn-outline-warning btn-sm min-touch d-flex align-items-center gap-2"
                data-bs-toggle="offcanvas"
                data-bs-target="#breakfastTrayOffcanvas"
                aria-controls="breakfastTrayOffcanvas"
            >
                <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                <span class="d-none d-sm-inline">Khay sáng</span>
                <span class="badge bg-warning text-dark" id="trayCountBadge" x-data x-text="$store.tray ? $store.tray.totalUnits : 0">0</span>
            </button>

            <?php if (isStageEnabled('1B') && isPageEnabled('auth')): ?>
                <a href="<?= e(url('/auth')) ?>" class="btn btn-warning btn-sm min-touch d-flex align-items-center gap-1 fw-semibold">
                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                    <span class="d-none d-sm-inline">Tài khoản</span>
                </a>
            <?php endif; ?>

            <button class="navbar-toggler min-touch" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse order-lg-2 justify-content-center" id="mainNavbar">
            <ul class="navbar-nav gap-lg-2 my-2 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'home' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/')) ?>">Trang chủ</a>
                </li>

                <?php if (isPageEnabled('calculator')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'calculator' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/calculator')) ?>">Tính ngưỡng</a>
                    </li>
                <?php endif; ?>

                <?php if (isPageEnabled('menus')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'menus' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/menus')) ?>">Từ điển món</a>
                    </li>
                <?php endif; ?>

                <?php if (isPageEnabled('analysis')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'analysis' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/analysis')) ?>">Phân tích</a>
                    </li>
                <?php endif; ?>

                <?php if (isStageEnabled('2') && isPageEnabled('compare')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'compare' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/compare')) ?>">So sánh</a>
                    </li>
                <?php endif; ?>

                <?php if (isStageEnabled('2') && isPageEnabled('gallery')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'gallery' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/gallery')) ?>">Thư viện</a>
                    </li>
                <?php endif; ?>

                <?php if (isStageEnabled('3') && isPageEnabled('knowledge')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'knowledge' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/knowledge')) ?>">Kiến thức</a>
                    </li>
                <?php endif; ?>

                <?php if (isPageEnabled('about')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'about' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/about')) ?>">Giới thiệu</a>
                    </li>
                <?php endif; ?>

                <?php if (isPageEnabled('privacy')): ?>
                    <li class="nav-item">
                        <a class="nav-link min-touch d-flex align-items-center <?= $activeNav === 'privacy' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/privacy')) ?>">Quyền riêng tư</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>
