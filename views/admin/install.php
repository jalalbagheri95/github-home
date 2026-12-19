<section class="admin-card">
    <h2>Initial setup</h2>
    <p>Enter the MySQL database credentials created in cPanel, then create the first administrator account. Database credentials are stored in a protected PHP configuration file, not in the database.</p>
    <?php if (!empty($error)): ?><div class="flash-message flash-message--error"><?= e($error) ?></div><?php endif; ?>
    <form class="admin-form" method="post" action="/panel" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="install">
        <h3>Database connection</h3>
        <div class="install-grid">
            <div class="form-row"><label for="db_host">Database host</label><input class="admin-input" id="db_host" name="db_host" value="<?= e($existing['host'] ?? 'localhost') ?>" required></div>
            <div class="form-row"><label for="db_port">Port</label><input class="admin-input" id="db_port" name="db_port" type="number" min="1" max="65535" value="<?= e($existing['port'] ?? 3306) ?>" required></div>
            <div class="form-row"><label for="db_name">Database name</label><input class="admin-input" id="db_name" name="db_name" value="<?= e($existing['name'] ?? '') ?>" required></div>
            <div class="form-row"><label for="db_user">Database username</label><input class="admin-input" id="db_user" name="db_user" value="<?= e($existing['user'] ?? '') ?>" required></div>
        </div>
        <div class="form-row"><label for="db_password">Database password</label><input class="admin-input" id="db_password" name="db_password" type="password" autocomplete="new-password" <?= empty($existing['name']) ? 'required' : '' ?>><span class="form-help">On an incomplete previous installation, leave this blank to reuse the saved password.</span></div>
        <hr>
        <h3>Administrator account</h3>
        <div class="install-grid">
            <div class="form-row"><label for="admin_username">Username</label><input class="admin-input" id="admin_username" name="admin_username" minlength="3" maxlength="80" autocomplete="username" required></div>
            <div class="form-row"><label for="admin_email">Email</label><input class="admin-input" id="admin_email" name="admin_email" type="email" maxlength="190" autocomplete="email" required></div>
            <div class="form-row"><label for="admin_password">Password</label><input class="admin-input" id="admin_password" name="admin_password" type="password" minlength="12" autocomplete="new-password" required><span class="form-help">At least 12 characters.</span></div>
            <div class="form-row"><label for="admin_password_confirm">Confirm password</label><input class="admin-input" id="admin_password_confirm" name="admin_password_confirm" type="password" minlength="12" autocomplete="new-password" required></div>
        </div>
        <div class="admin-actions"><button class="admin-button" type="submit">Install application</button></div>
    </form>
    <p class="admin-footer-note">Before installation, create a MySQL database and user in cPanel, then assign the user all privileges on that database. The application does not create cPanel databases automatically.</p>
</section>
