<section class="admin-card">
    <h2>GitHub profile source</h2>
    <p>Public profile details, repositories, organizations and the profile README are retrieved from the official GitHub REST API. The username may be entered as a handle or profile URL.</p>
    <form class="admin-form" method="post" action="/panel/github" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="save_github">
        <div class="form-row"><label for="github_username">GitHub username or profile URL</label><input class="admin-input" id="github_username" name="github_username" value="<?= e($githubUsername) ?>" required></div>
        <div class="form-row"><label for="github_token">GitHub Personal Access Token (optional)</label><input class="admin-input" id="github_token" name="github_token" type="password" autocomplete="new-password" placeholder="<?= $hasToken ? 'Token is saved; leave blank to keep it' : 'Paste token to enable GraphQL data' ?>"><span class="form-help">Validated with GitHub before saving, encrypted at rest with AES-256-GCM, and used only server-side for pinned repositories and the contribution calendar. It is never sent to the browser.</span></div>
        <?php if ($hasToken): ?><label class="admin-checkbox"><input type="checkbox" name="clear_github_token" value="1"> Remove saved token</label><?php endif; ?>
        <div class="admin-actions"><button class="admin-button" type="submit">Save GitHub settings</button></div>
    </form>
</section>
<section class="admin-card">
    <h2>Refresh GitHub data</h2>
    <p>Data is cached for 12 hours. Expired data refreshes automatically on the next public request. Manual refresh requests all enabled data sources, then clears cached HTML only after a successful refresh. If any required endpoint fails, the existing cache remains intact.</p>
    <div class="log-meta"><span>GraphQL token: <?= $hasToken ? 'Configured' : 'Not configured' ?></span><span>GraphQL cache: <?= $graphqlCacheAt ? e(date('Y-m-d H:i:s', $graphqlCacheAt)) : 'Not fetched' ?></span></div>
    <form method="post" action="/panel/github">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="refresh_github">
        <button class="admin-button" type="submit">Fetch latest GitHub data now</button>
    </form>
</section>
<section class="admin-card">
    <h2>Token permissions</h2>
    <p>GraphQL requires authentication. Use a token that can read the public profile and public repository metadata. To include private contribution counts, grant the appropriate read-user permission. Keep the token secret and never place it in JavaScript or public files.</p>
    <p><a href="https://github.com/settings/personal-access-tokens" target="_blank" rel="noopener noreferrer">Manage GitHub personal access tokens</a></p>
</section>
