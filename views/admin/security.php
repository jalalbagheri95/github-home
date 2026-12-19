<section class="admin-card">
    <h2>Change administrator password</h2>
    <p>Enter the current password before setting a new one. New passwords must contain at least 12 characters.</p>
    <form class="admin-form" method="post" action="/panel/security" autocomplete="off">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="change_password">
        <div class="form-row"><label for="old_password">Current password</label><input class="admin-input" id="old_password" name="old_password" type="password" autocomplete="current-password" required></div>
        <div class="form-row"><label for="new_password">New password</label><input class="admin-input" id="new_password" name="new_password" type="password" minlength="12" autocomplete="new-password" required></div>
        <div class="form-row"><label for="new_password_confirm">Confirm new password</label><input class="admin-input" id="new_password_confirm" name="new_password_confirm" type="password" minlength="12" autocomplete="new-password" required></div>
        <div class="admin-actions"><button class="admin-button" type="submit">Change password</button></div>
    </form>
</section>
