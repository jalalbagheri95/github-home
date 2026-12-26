<?php
$login = (string)($profile['login'] ?? GithubService::username());
$profileUrl = (string)($profile['html_url'] ?? 'https://github.com/' . rawurlencode($login));
$avatar = (string)($profile['avatar_url'] ?? '');
$identity = get_profile_identity();
$displayName = $identity['name'] !== '' ? $identity['name'] : (trim((string)($profile['name'] ?? '')) ?: $login);
$bio = $identity['description'] !== '' ? $identity['description'] : trim((string)($profile['bio'] ?? ''));
$jobTitle = $identity['job_title'];
$website = $identity['website'] !== '' ? $identity['website'] : trim((string)($profile['blog'] ?? ''));
if ($website !== '' && !preg_match('~^https?://~i', $website)) {
    $website = 'https://' . $website;
}
$telegram = '';
foreach ($socialLinks as $item) {
    if (strtolower((string)($item['label'] ?? '')) === 'telegram') {
        $telegram = (string)$item['url'];
        break;
    }
}
?>
<div class="profile-avatar-wrap">
    <?php if ($avatar !== ''): ?>
        <img class="profile-avatar" src="<?= e($avatar) ?>" alt="<?= e($displayName) ?> profile picture" loading="lazy" width="296" height="296">
    <?php else: ?>
        <div class="profile-avatar profile-avatar--placeholder" aria-hidden="true"><?= e(strtoupper(substr($login, 0, 1))) ?></div>
    <?php endif; ?>
</div>
<div class="profile-names">
    <h1><?= e($displayName) ?></h1>
    <p><?= e($jobTitle !== '' ? $jobTitle : $login) ?></p>
    <?php if ($jobTitle !== ''): ?><span class="profile-handle"><?= e($login) ?></span><?php endif; ?>
</div>
<?php if ($bio !== ''): ?>
    <p class="profile-bio"><?= e($bio) ?></p>
<?php endif; ?>
<a class="follow-button" href="<?= e($profileUrl) ?>" target="_blank" rel="noopener noreferrer">Follow</a>
<div class="follow-stats">
    <a href="<?= e($profileUrl) ?>?tab=followers"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M10.5 8a2.5 2.5 0 1 0-2.5-2.5A2.5 2.5 0 0 0 10.5 8ZM5.5 8A2.5 2.5 0 1 0 3 5.5 2.5 2.5 0 0 0 5.5 8Zm5 1c-2.2 0-4 1.15-4 2.57V13h8v-1.43C14.5 10.15 12.7 9 10.5 9ZM5.5 9C3.02 9 1 10.15 1 11.57V13h4.5v-1.43c0-.85.38-1.64 1.03-2.25A7.2 7.2 0 0 0 5.5 9Z"/></svg><strong><?= number_format((int)($profile['followers'] ?? 0)) ?></strong> followers</a>
    <span>·</span>
    <a href="<?= e($profileUrl) ?>?tab=following"><strong><?= number_format((int)($profile['following'] ?? 0)) ?></strong> following</a>
</div>
<ul class="profile-details">
    <?php if (!empty($profile['company'])): ?>
        <li><span class="detail-icon">⌂</span><span><?= e($profile['company']) ?></span></li>
    <?php endif; ?>
    <?php if (!empty($profile['location'])): ?>
        <li><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1.5a5 5 0 0 0-5 5c0 3.3 5 8 5 8s5-4.7 5-8a5 5 0 0 0-5-5Zm0 7A2 2 0 1 1 8 4.5a2 2 0 0 1 0 4Z"/></svg><span><?= e($profile['location']) ?></span></li>
    <?php endif; ?>
    <li><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13Zm.75 3v3.19l2.13 1.28-.77 1.28L7.25 8.5v-4Z"/></svg><span id="visitor-timezone">Local time</span></li>
    <?php if ($website !== ''): ?>
        <li><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M6.3 9.7a.75.75 0 0 1 0-1.06l2.34-2.34a2.25 2.25 0 0 1 3.18 3.18l-1.6 1.6a2.25 2.25 0 0 1-3.18 0 .75.75 0 0 1 1.06-1.06.75.75 0 0 0 1.06 0l1.6-1.6a.75.75 0 0 0-1.06-1.06L7.36 9.7a.75.75 0 0 1-1.06 0Zm3.4-3.4a.75.75 0 0 1 0 1.06L7.36 9.7a2.25 2.25 0 0 1-3.18-3.18l1.6-1.6a2.25 2.25 0 0 1 3.18 0A.75.75 0 0 1 7.9 5.98a.75.75 0 0 0-1.06 0l-1.6 1.6A.75.75 0 0 0 6.3 8.64l2.34-2.34a.75.75 0 0 1 1.06 0Z"/></svg><a href="<?= e($website) ?>" target="_blank" rel="noopener noreferrer"><?= e(preg_replace('~^https?://~', '', rtrim($website, '/'))) ?></a></li>
    <?php endif; ?>
    <?php if ($telegram !== ''): ?>
        <li><span class="detail-icon">↗</span><a href="<?= e($telegram) ?>" target="_blank" rel="noopener noreferrer">Telegram</a></li>
    <?php endif; ?>
</ul>
<?php if ($organizations !== []): ?>
    <section class="organization-block">
        <h2>Organizations</h2>
        <div class="organization-list">
            <?php foreach ($organizations as $organization): ?>
                <?php if (!is_array($organization) || empty($organization['login'])) continue; ?>
                <a href="<?= e('https://github.com/' . rawurlencode((string)$organization['login'])) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($organization['login']) ?>">
                    <?php if (!empty($organization['avatar_url'])): ?><img src="<?= e($organization['avatar_url']) ?>" alt="" loading="lazy" width="32" height="32"><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
