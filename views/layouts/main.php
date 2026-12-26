<?php
$profile = is_array($profile ?? null) ? $profile : null;
$organizations = is_array($organizations ?? null) ? $organizations : [];
$socialLinks = is_array($socialLinks ?? null) ? $socialLinks : [];
$login = (string)($profile['login'] ?? GithubService::username());
$displayName = trim((string)($profile['name'] ?? '')) ?: $login;
$profileUrl = (string)($profile['html_url'] ?? 'https://github.com/' . rawurlencode($login));
$description = trim((string)($profile['bio'] ?? ''));
if ($description === '') $description = 'Developer profile, open-source projects and GitHub activity.';
$canonicalUrl = app_url(($activeTab ?? 'overview') === 'repositories' ? 'repositories' : '');
$shareImageUrl = app_url('assets/images/social-card.png');
$sameAs = [$profileUrl];
foreach ($socialLinks as $socialLink) {
    if (!empty($socialLink['url']) && filter_var($socialLink['url'], FILTER_VALIDATE_URL)) $sameAs[] = (string)$socialLink['url'];
}
$sameAs = array_values(array_unique($sameAs));
$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => ($activeTab ?? 'overview') === 'overview' ? 'ProfilePage' : 'CollectionPage',
    'name' => $displayName . ' · Developer profile',
    'url' => $canonicalUrl,
    'description' => $description,
    'primaryImageOfPage' => $shareImageUrl,
    'mainEntity' => [
        '@type' => 'Person',
        'name' => $displayName,
        'alternateName' => $login,
        'url' => $profileUrl,
        'image' => (string)($profile['avatar_url'] ?? $shareImageUrl),
        'description' => $description,
        'sameAs' => $sameAs,
    ],
];
$metaTitle = $displayName . ' · ' . (($activeTab ?? '') === 'repositories' ? 'Repositories' : 'Developer profile');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="<?= e($description) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/images/favicon-16.png">
    <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">
    <meta property="og:type" content="<?= ($activeTab ?? 'overview') === 'overview' ? 'profile' : 'website' ?>">
    <meta property="profile:username" content="<?= e($login) ?>">
    <meta property="og:site_name" content="<?= e(app_title()) ?>">
    <meta property="og:title" content="<?= e($metaTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e($shareImageUrl) ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Developer profile and open-source projects">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($metaTitle) ?>">
    <meta name="twitter:description" content="<?= e($description) ?>">
    <meta name="twitter:image" content="<?= e($shareImageUrl) ?>">
    <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <title><?= e($metaTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/main.css?v=1.0.5">
    <script src="/assets/js/main.js?v=1.0.5" defer></script>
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
