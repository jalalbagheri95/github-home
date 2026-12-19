<section class="admin-card">
    <h2>Application status</h2>
    <p>The public profile is generated from GitHub data. Cached data is reused for 12 hours by default, and the cache is refreshed automatically after expiry or manually from GitHub settings.</p>
    <div class="admin-stat-grid">
        <div class="admin-stat"><span>GitHub account</span><strong><?= e($githubUsername) ?></strong></div>
        <div class="admin-stat"><span>Data cache lifetime</span><strong><?= e((int)round($cacheTtl / 3600)) ?> hours</strong></div>
        <div class="admin-stat"><span>Debug mode</span><strong><?= $debugMode ? 'Enabled' : 'Disabled' ?></strong></div>
    </div>
    <div class="log-meta"><span>Last data cache write: <?= $lastRefresh ? e(date('Y-m-d H:i:s', $lastRefresh)) : 'Not fetched yet' ?></span></div>
    <div class="admin-actions">
        <a class="admin-button" href="/panel/github">GitHub settings</a>
        <a class="admin-button admin-button--secondary" href="/" target="_blank" rel="noopener noreferrer">View public profile</a>
    </div>
</section>
<section class="admin-card">
    <h2>Cache behavior</h2>
    <p>When the 12-hour cache expires, the next public page request attempts to refresh the required GitHub data. If GitHub is unavailable, the last valid cached data is retained and served instead. A successful manual refresh replaces the data cache and clears both public HTML pages.</p>
</section>
