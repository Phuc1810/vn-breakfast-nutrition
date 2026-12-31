<?php
declare(strict_types=1);
$fallbackDishImg = asset('assets/img/dish-placeholder.png');
$bsvAppConfig = [
    'baseUrl'        => url('/'),
    'apiDishesUrl'   => url('/api/dishes'),
    'apiAnalyzeUrl'  => url('/api/analyze'),
    'placeholderImg' => $fallbackDishImg,
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription ?? (string)config('default_meta_description', '')) ?>">
    <meta name="csrf-token" content="<?= e($csrfToken ?? '') ?>">
    <title><?= e($pageTitle ?? (string)config('name', 'Bếp Sáng Việt')) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=JetBrains+Mono:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">

    <script>
        window.BSV_APP = <?= json_encode($bsvAppConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script defer src="<?= e(asset('assets/js/api.js')) ?>"></script>
    <script defer src="<?= e(asset('assets/js/nutrition-engine.js')) ?>"></script>
    <script defer src="<?= e(asset('assets/js/tray-store.js')) ?>"></script>
    <?php foreach (($externalScripts ?? []) as $externalSrc): ?>
        <script defer src="<?= e((string)$externalSrc) ?>"></script>
    <?php endforeach; ?>
    <?php foreach (($pageScripts ?? []) as $scriptPath): ?>
        <script defer src="<?= e(asset((string)$scriptPath)) ?>"></script>
    <?php endforeach; ?>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <script defer src="<?= e(asset('assets/js/scroll-reveal.js')) ?>"></script>
    <script defer src="<?= e(asset('assets/js/dish-media-fit.js')) ?>"></script>
</head>
<body class="bsv-theme-parchment d-flex flex-column min-vh-100">

    <?php if (!empty($emergencyNotice)): ?>
        <?php
            $noticeLevel = (string)($emergencyNotice['level'] ?? 'warning');
            $noticeDismissible = !empty($emergencyNotice['dismissible']);
            $noticeHash = (string)($emergencyNotice['hash'] ?? '');
            $noticeIcon = match ($noticeLevel) {
                'danger' => 'fa-circle-exclamation',
                'info'   => 'fa-circle-info',
                default  => 'fa-triangle-exclamation',
            };
        ?>
        <div
            id="emergencyNoticeBanner"
            class="alert alert-<?= e($noticeLevel) ?> mb-0 rounded-0 py-2 border-0"
            role="alert"
            data-notice-hash="<?= e($noticeHash) ?>"
            data-notice-dismissible="<?= $noticeDismissible ? '1' : '0' ?>"
        >
            <div class="container d-flex align-items-center justify-content-between gap-2">
                <div class="flex-grow-1 text-center small">
                    <i class="fa-solid <?= e($noticeIcon) ?> me-2" aria-hidden="true"></i>
                    <?php if (!empty($emergencyNotice['title'])): ?>
                        <strong class="me-1"><?= e((string)$emergencyNotice['title']) ?>:</strong>
                    <?php endif; ?>
                    <span><?= e((string)$emergencyNotice['message']) ?></span>
                </div>
                <?php if ($noticeDismissible): ?>
                    <button
                        type="button"
                        class="btn-close min-touch flex-shrink-0"
                        id="emergencyNoticeCloseBtn"
                        aria-label="Ẩn thông báo này trong phiên hiện tại"
                    ></button>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($noticeDismissible && $noticeHash !== ''): ?>
            <script>
                (function () {
                    var banner = document.getElementById('emergencyNoticeBanner');
                    var closeBtn = document.getElementById('emergencyNoticeCloseBtn');
                    if (!banner) return;
                    var key = 'bsv_notice_dismissed_' + banner.getAttribute('data-notice-hash');
                    try {
                        if (window.sessionStorage && sessionStorage.getItem(key) === '1') {
                            banner.classList.add('d-none');
                        }
                    } catch (err) {}
                    if (closeBtn) {
                        closeBtn.addEventListener('click', function () {
                            banner.classList.add('d-none');
                            try {
                                if (window.sessionStorage) sessionStorage.setItem(key, '1');
                            } catch (err) {}
                        });
                    }
                })();
            </script>
        <?php endif; ?>
    <?php endif; ?>

    <?php require app_root('app/Views/partials/header.php'); ?>

    <main class="flex-grow-1">
        <?= $content ?>
    </main>

    <?php require app_root('app/Views/partials/tray-offcanvas.php'); ?>
    <?php require app_root('app/Views/partials/footer.php'); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var fallbackSrc = <?= json_encode($fallbackDishImg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
            document.addEventListener('error', function (event) {
                var target = event.target;
                if (!target || target.tagName !== 'IMG' || !target.hasAttribute('data-fallback-dish')) {
                    return;
                }
                if (target.dataset.fallbackApplied === '1') {
                    return;
                }
                target.dataset.fallbackApplied = '1';
                target.src = fallbackSrc;
            }, true);
        })();
    </script>
</body>
</html>
