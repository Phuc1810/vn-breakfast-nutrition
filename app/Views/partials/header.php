<?php
declare(strict_types=1);
$activeNav = $activeNav ?? '';
?>
<header class="border-bottom border-secondary sticky-top bg-dark bg-opacity-95">
    <nav class="navbar navbar-expand-lg navbar-dark container py-2">
        <a class="navbar-brand fw-bold text-warning d-flex align-items-center gap-2" href="<?= e(url('/')) ?>">
            <i class="fa-solid fa-bowl-food"></i>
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
                <i class="fa-solid fa-utensils"></i>
                <span class="d-none d-sm-inline">Khay sáng</span>
                <span class="badge bg-warning text-dark" id="trayCountBadge">0</span>
            </button>

            <?php if (isStageEnabled('1B')): ?>
                <a href="<?= e(url('/auth')) ?>" class="btn btn-warning btn-sm min-touch d-flex align-items-center gap-1 fw-semibold">
                    <i class="fa-regular fa-user"></i>
                    <span class="d-none d-sm-inline">Tài khoản</span>
                </a>
            <?php endif; ?>

            <button class="navbar-toggler min-touch" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse order-lg-2 justify-content-center" id="mainNavbar">
            <ul class="navbar-nav gap-lg-2 my-2 my-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'home' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/')) ?>">Trang chủ</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'calculator' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/calculator')) ?>">Tính ngưỡng</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'menus' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/menus')) ?>">Từ điển món</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'analysis' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/analysis')) ?>">Phân tích</a>
                </li>

                <?php if (isStageEnabled('2')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeNav === 'compare' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/compare')) ?>">So sánh</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeNav === 'gallery' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/gallery')) ?>">Thư viện</a>
                    </li>
                <?php endif; ?>

                <?php if (isStageEnabled('3')): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeNav === 'knowledge' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/knowledge')) ?>">Kiến thức</a>
                    </li>
                <?php endif; ?>

                <li class="nav-item">
                    <a class="nav-link <?= $activeNav === 'about' ? 'active text-warning fw-semibold' : '' ?>" href="<?= e(url('/about')) ?>">Giới thiệu</a>
                </li>
            </ul>
        </div>
    </nav>
</header>
