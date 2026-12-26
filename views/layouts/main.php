<?php
$profile = is_array($profile ?? null) ? $profile : null;
$organizations = is_array($organizations ?? null) ? $organizations : [];
$socialLinks = is_array($socialLinks ?? null) ? $socialLinks : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="Developer profile, open-source projects and repositories.">
    <title><?= e(($title ?? 'Overview') . ' · ' . app_title()) ?></title>
    <link rel="stylesheet" href="/assets/css/main.css?v=1.0.2">
    <script src="/assets/js/main.js?v=1.0.2" defer></script>
</head>
<body>
    <?php require APP_ROOT . '/views/public/partials/header.php'; ?>

    <div class="page-shell<?= $profile ? '' : ' page-shell--single' ?>">
        <?php if ($profile): ?>
            <aside class="sidebar" aria-label="Profile information">
                <?php require APP_ROOT . '/views/public/partials/sidebar.php'; ?>
            </aside>
        <?php endif; ?>
        <main class="main-content" id="main-content">
            <?= $content ?? '' ?>
        </main>
    </div>

    <?php require APP_ROOT . '/views/public/partials/footer.php'; ?>
</body>
</html>
