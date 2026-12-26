<section class="admin-card">
    <h2>Installed version</h2>
    <div class="admin-stat-grid">
        <div class="admin-stat"><span>Current version</span><strong><?= e($currentVersion) ?></strong></div>
        <div class="admin-stat"><span>Update source</span><strong>GitHub Releases</strong></div>
        <div class="admin-stat"><span>Update backup</span><strong>Automatic</strong></div>
    </div>
    <p class="admin-footer-note">Updates are downloaded only from the official github-home repository. The archive SHA-256 digest is verified before installation. Database configuration, cache, logs and stored data are not overwritten.</p>
</section>

<?php if (!empty($updateError)): ?>
    <section class="admin-card">
        <h2>Update check unavailable</h2>
        <div class="flash-message flash-message--error" role="alert"><?= e($updateError) ?></div>
        <p>Publish a stable GitHub Release with an asset named <code>github-home-X.Y.Z.zip</code> and a SHA-256 digest to enable in-panel updates.</p>
    </section>
<?php elseif (is_array($release)): ?>
    <section class="admin-card">
        <h2>Latest stable release: <?= e($release['version']) ?></h2>
        <div class="log-meta">
            <span><?= !empty($release['available']) ? 'A newer version is available.' : (!empty($release['release_older']) ? 'The published release is older than the installed app version. Review the version numbering.' : 'This installation is up to date.') ?></span>
            <?php if (!empty($release['published_at'])): ?><span>Published: <?= e(date('Y-m-d H:i', strtotime($release['published_at']))) ?></span><?php endif; ?>
            <span>Package: <?= e($release['asset_name']) ?></span>
        </div>
        <?php if (!empty($release['notes'])): ?>
            <h3>Release notes</h3>
            <pre class="log-viewer"><?= e($release['notes']) ?></pre>
        <?php endif; ?>
        <div class="admin-actions">
            <form method="post" action="/panel/update">
                <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                <input type="hidden" name="action" value="check_update">
                <button class="admin-button admin-button--secondary" type="submit">Check again</button>
            </form>
            <?php if (!empty($release['available'])): ?>
                <form method="post" action="/panel/update" class="js-confirm-update" data-version="<?= e($release['version']) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                    <input type="hidden" name="action" value="apply_update">
                    <button class="admin-button" type="submit">Download and install update</button>
                </form>
            <?php endif; ?>
            <?php if (!empty($release['html_url'])): ?><a class="admin-button admin-button--secondary" href="<?= e($release['html_url']) ?>" target="_blank" rel="noopener noreferrer">View GitHub release</a><?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="admin-card">
    <h2>Safety and recovery</h2>
    <p>Before replacing application files, the updater saves their previous copies under <code>storage/updates/backups/</code>. If installation fails while copying files, the updater attempts to restore the originals. The updater does not delete files from the installation.</p>
    <p>Keep a separate hosting backup before major releases. Database migrations are not run automatically; releases that require schema changes must include a separately reviewed migration procedure.</p>
</section>
