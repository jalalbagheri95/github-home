<nav class="admin-nav" aria-label="Admin navigation">
    <a class="<?= ($activePage ?? '') === 'dashboard' ? 'is-active' : '' ?>" href="/panel">Dashboard</a>
    <a class="<?= ($activePage ?? '') === 'github' ? 'is-active' : '' ?>" href="/panel/github">GitHub</a>
    <a class="<?= ($activePage ?? '') === 'settings' ? 'is-active' : '' ?>" href="/panel/settings">Settings</a>
    <a class="<?= ($activePage ?? '') === 'security' ? 'is-active' : '' ?>" href="/panel/security">Security</a>
    <a class="<?= ($activePage ?? '') === 'update' ? 'is-active' : '' ?>" href="/panel/update">Updates</a>
    <a class="<?= ($activePage ?? '') === 'logs' ? 'is-active' : '' ?>" href="/panel/logs">Logs</a>
</nav>
