<section class="admin-card">
    <h2>Social links</h2>
    <p>These links are managed locally and shown in the public profile footer. Telegram is also shown in the sidebar.</p>
    <form class="admin-form" method="post" action="/panel/settings">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="save_social">
        <?php foreach (['Website', 'Telegram', 'LinkedIn', 'Instagram', 'X', 'WordPress'] as $label): ?>
            <?php $field = 'social_' . strtolower($label === 'X' ? 'x' : $label); ?>
            <div class="form-row"><label for="<?= e($field) ?>"><?= e($label) ?> URL</label><input class="admin-input" id="<?= e($field) ?>" name="<?= e($field) ?>" type="url" value="<?= e($social[$label] ?? '') ?>" placeholder="https://"></div>
        <?php endforeach; ?>
        <div class="admin-actions"><button class="admin-button" type="submit">Save social links</button></div>
    </form>
</section>
<section class="admin-card">
    <h2>Debug mode</h2>
    <p>When enabled, PHP and application diagnostics are recorded with more detail. Errors are never displayed publicly. Important errors continue to be logged when Debug is disabled.</p>
    <form class="admin-form" method="post" action="/panel/settings">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="save_debug">
        <label class="admin-checkbox"><input type="checkbox" name="debug_mode" value="1" <?= $debugMode ? 'checked' : '' ?>> Enable detailed debug logging</label>
        <div class="admin-actions"><button class="admin-button" type="submit">Save debug setting</button></div>
    </form>
</section>
