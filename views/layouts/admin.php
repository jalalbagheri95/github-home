<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e(($title ?? 'Admin') . ' · Profile settings') ?></title>
    <link rel="stylesheet" href="/assets/css/main.css?v=1.0.4">
    <script src="/assets/js/admin.js?v=1.0.4" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="github-mark" href="/" aria-label="Public profile">
                <svg data-component="Octicon" aria-hidden="true" focusable="false" class="octicon octicon-mark-github" viewBox="0 0 24 24" width="32" height="32" fill="currentColor" display="inline-block" overflow="visible" style="vertical-align:text-bottom">
                    <path d="M10.226 17.284c-2.965-.36-5.054-2.493-5.054-5.256 0-1.123.404-2.336 1.078-3.144-.292-.741-.247-2.314.09-2.965.898-.112 2.111.36 2.83 1.01.853-.269 1.752-.404 2.853-.404 1.1 0 1.999.135 2.807.382.696-.629 1.932-1.1 2.83-.988.315.606.36 2.179.067 2.942.72.854 1.101 2 1.101 3.167 0 2.763-2.089 4.852-5.098 5.234.763.494 1.28 1.572 1.28 2.807v2.336c0 .674.561 1.056 1.235.786 4.066-1.55 7.255-5.615 7.255-10.646C23.5 6.188 18.334 1 11.978 1 5.62 1 .5 6.188.5 12.545c0 4.986 3.167 9.12 7.435 10.669.606.225 1.19-.18 1.19-.786V20.63a2.9 2.9 0 0 1-1.078.224c-1.483 0-2.359-.808-2.987-2.313-.247-.607-.517-.966-1.034-1.033-.27-.023-.359-.135-.359-.27 0-.27.45-.471.898-.471.652 0 1.213.404 1.797 1.235.45.651.921.943 1.483.943.561 0 .92-.202 1.437-.719.382-.381.674-.718.944-.943"></path>
                </svg>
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
