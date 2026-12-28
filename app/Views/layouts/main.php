<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken ?? '') ?>">
    <title><?= e($pageTitle ?? config('name')) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
    <style>
        /* Semantic Nutrition Tokens (PROJECT_SPEC §9.2) */
        :root {
            --nutri-safe: #22c55e;
            --nutri-warn: #f59e0b;
            --nutri-danger: #ef4444;
            --nutri-protein: #38bdf8;
            --nutri-carb: #fbbf24;
            --nutri-fat: #a78bfa;
            --nutri-sugar: #fb7185;
            --nutri-sodium: #94a3b8;
        }
        .min-touch { min-width: 44px; min-height: 44px; }
    </style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-dark text-light d-flex flex-column min-vh-100">

    <?php if (!empty($emergencyNotice)): ?>
        <div class="alert alert-<?= e($emergencyNotice['level'] ?? 'warning') ?> mb-0 rounded-0 text-center py-2" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            <?= e((string)$emergencyNotice['message']) ?>
        </div>
    <?php endif; ?>

    <?php require app_root('app/Views/partials/header.php'); ?>

    <main class="flex-grow-1">
        <?= $content ?>
    </main>

    <?php require app_root('app/Views/partials/tray-offcanvas.php'); ?>
    <?php require app_root('app/Views/partials/footer.php'); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(asset('assets/js/api.js')) ?>"></script>
</body>
</html>
