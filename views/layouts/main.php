<?php
$profile = is_array($profile ?? null) ? $profile : null;
$organizations = is_array($organizations ?? null) ? $organizations : [];
$socialLinks = is_array($socialLinks ?? null) ? $socialLinks : [];
$identity = get_profile_identity();
$login = (string)($profile['login'] ?? GithubService::username());
$githubName = trim((string)($profile['name'] ?? '')) ?: $login;
$displayName = $identity['name'] !== '' ? $identity['name'] : $githubName;
$profileUrl = (string)($profile['html_url'] ?? 'https://github.com/' . rawurlencode($login));
$description = $identity['description'] !== '' ? $identity['description'] : trim((string)($profile['bio'] ?? ''));
if ($description === '') $description = 'Developer profile, open-source projects and GitHub activity.';
$jobTitle = $identity['job_title'];
$websiteUrl = $identity['website'] !== '' ? $identity['website'] : trim((string)($profile['blog'] ?? ''));
$canonicalUrl = app_url(($activeTab ?? 'overview') === 'repositories' ? 'repositories' : '');
$customShareImage = get_profile_share_image();
$shareImagePath = $customShareImage !== '' ? APP_ROOT . '/storage/media/' . $customShareImage : '';
if ($shareImagePath !== '' && !is_file($shareImagePath)) { $customShareImage = ''; $shareImagePath = ''; }
$shareImageDimensions = $shareImagePath !== '' ? @getimagesize($shareImagePath) : false;
$shareImageVersion = $shareImagePath !== '' && is_file($shareImagePath) ? (string)filemtime($shareImagePath) : '';
$shareImageUrl = $customShareImage !== '' ? app_url('media/share-card?v=' . rawurlencode($shareImageVersion)) : (string)($profile['avatar_url'] ?? '');
if ($shareImageUrl === '') $shareImageUrl = app_url('assets/images/social-card.png');
$sameAs = [$profileUrl];
if ($websiteUrl !== '' && filter_var($websiteUrl, FILTER_VALIDATE_URL)) $sameAs[] = $websiteUrl;
foreach ($socialLinks as $socialLink) {
    if (!empty($socialLink['url']) && filter_var($socialLink['url'], FILTER_VALIDATE_URL)) $sameAs[] = (string)$socialLink['url'];
}
$sameAs = array_values(array_unique($sameAs));
$personImage = (string)($profile['avatar_url'] ?? $shareImageUrl);
$person = [
    '@type' => 'Person',
    'name' => $displayName,
    'alternateName' => $login,
    'url' => $websiteUrl !== '' ? $websiteUrl : $profileUrl,
    'image' => $personImage,
    'description' => $description,
    'sameAs' => $sameAs,
];
if ($jobTitle !== '') $person['jobTitle'] = $jobTitle;
if ($identity['knows_about'] !== []) $person['knowsAbout'] = $identity['knows_about'];
$structuredData = [
    '@context' => 'https://schema.org',
    '@type' => ($activeTab ?? 'overview') === 'overview' ? 'ProfilePage' : 'CollectionPage',
    'name' => $displayName . ' · ' . ($jobTitle !== '' ? $jobTitle : 'Developer profile'),
    'url' => $canonicalUrl,
    'description' => $description,
    'primaryImageOfPage' => $shareImageUrl,
    'mainEntity' => $person,
];
$metaTitle = $displayName . ' · ' . ($jobTitle !== '' ? $jobTitle : 'Developer profile') . (($activeTab ?? '') === 'repositories' ? ' · Repositories' : '');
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
    <?php if ($customShareImage !== ''): ?><meta property="og:image:type" content="<?= e(match (strtolower(pathinfo($customShareImage, PATHINFO_EXTENSION))) { 'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', default => 'image/png' }) ?>">
    <?php if (is_array($shareImageDimensions)): ?><meta property="og:image:width" content="<?= e((string)$shareImageDimensions[0]) ?>">
    <meta property="og:image:height" content="<?= e((string)$shareImageDimensions[1]) ?>"><?php endif; ?><?php endif; ?>
    <meta property="og:image:alt" content="<?= e($displayName . ($jobTitle !== '' ? ' · ' . $jobTitle : '')) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($metaTitle) ?>">
    <meta name="twitter:description" content="<?= e($description) ?>">
    <meta name="twitter:image" content="<?= e($shareImageUrl) ?>">
    <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <title><?= e($metaTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/main.css?v=1.0.7">
    <script src="/assets/js/main.js?v=1.0.7" defer></script>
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
