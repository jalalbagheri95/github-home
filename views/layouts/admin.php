<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e(($title ?? 'Admin') . ' · Profile settings') ?></title>
    <link rel="stylesheet" href="/assets/css/main.css?v=1.0.1">
    <script src="/assets/js/admin.js?v=1.0.0" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="github-mark" href="/" aria-label="Public profile">
                <svg viewBox="0 0 24 24" preserveAspectRatio="xMidYMid meet" aria-hidden="true"><path fill="currentColor" d="M12 .9a11.1 11.1 0 0 0-3.51 21.63c.56.1.76-.24.76-.54v-2.1c-3.1.67-3.76-1.32-3.76-1.32-.5-1.28-1.23-1.62-1.23-1.62-1.01-.69.08-.68.08-.68 1.12.08 1.71 1.15 1.71 1.15 1 .1 1.53-.76 1.82-1.3.1-.71.39-1.2.71-1.48-2.48-.28-5.09-1.24-5.09-5.52 0-1.22.44-2.22 1.15-3-.12-.28-.5-1.42.11-2.96 0 0 .94-.3 3.06 1.15a10.6 10.6 0 0 1 5.57 0c2.12-1.45 3.05-1.15 3.05-1.15.61 1.54.23 2.68.12 2.96.71.78 1.14 1.78 1.14 3 0 4.29-2.61 5.23-5.1 5.51.4.35.76 1.03.76 2.08v3.28c0 .3.2.65.77.54A11.1 11.1 0 0 0 12 .9Z"/></svg>
            </a>
            <nav class="profile-tabs"><a class="profile-tab" href="/">View profile</a><a class="profile-tab is-active" href="/panel">Admin</a></nav>
        </div>
    </header>
    <main class="admin-shell">
        <?php if (!empty($admin)): ?>
            <div class="admin-topline">
                <div><h1><?= e($title ?? 'Admin panel') ?></h1><p>Signed in as <?= e($admin['username']) ?></p></div>
                <form method="post" action="/panel">
                    <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button class="admin-button admin-button--secondary" type="submit">Sign out</button>
                </form>
            </div>
            <?php require APP_ROOT . '/views/admin/partials/navigation.php'; ?>
        <?php else: ?>
            <div class="admin-topline"><div><h1><?= e($title ?? 'Admin panel') ?></h1><p>Minimal GitHub Profile</p></div></div>
        <?php endif; ?>

        <?php if (!empty($flashMessage)): ?>
            <div class="flash-message flash-message--<?= e($flashMessage['type'] ?? 'success') ?>" role="status"><?= e($flashMessage['message'] ?? '') ?></div>
        <?php endif; ?>
        <?= $content ?? '' ?>
    </main>
    <footer class="site-footer"><div class="footer-inner"><div class="footer-left"><span>Minimal GitHub Profile</span><span>PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?></span><span>v<?= e(APP_VERSION) ?></span></div><a href="/" class="footer-social">Open public profile</a></div></footer>
</body>
</html>
