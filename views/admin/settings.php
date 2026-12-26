<section class="admin-card">
    <h2>Professional identity & SEO</h2>
    <p>These details are stored locally and are independent from GitHub. Empty fields fall back to the corresponding GitHub profile values.</p>
    <form class="admin-form" method="post" action="/panel/settings" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="save_identity">
        <div class="form-row"><label for="identity_name">Display name</label><input class="admin-input" id="identity_name" name="identity_name" maxlength="160" value="<?= e($identity['name']) ?>" placeholder="Your full name"></div>
        <div class="form-row"><label for="identity_job_title">Professional title</label><input class="admin-input" id="identity_job_title" name="identity_job_title" maxlength="160" value="<?= e($identity['job_title']) ?>" placeholder="e.g. Full-stack PHP Developer"></div>
        <div class="form-row"><label for="identity_description">Professional bio / SEO description</label><textarea class="admin-textarea" id="identity_description" name="identity_description" maxlength="500" rows="4"><?= e($identity['description']) ?></textarea></div>
        <div class="form-row"><label for="identity_website">Personal website</label><input class="admin-input" id="identity_website" name="identity_website" type="url" value="<?= e($identity['website']) ?>" placeholder="https://"></div>
        <div class="form-row"><label for="identity_knows_about">Expertise / topics</label><textarea class="admin-textarea" id="identity_knows_about" name="identity_knows_about" rows="4" placeholder="PHP&#10;WordPress&#10;Web development"><?= e(implode("\n", $identity['knows_about'])) ?></textarea><span class="form-help">Enter one topic per line (or separate them with commas), up to 30 topics.</span></div>
        <div class="form-row"><label for="share_image">Social sharing image</label>
            <?php if ($shareImageFile !== '' && is_file(APP_ROOT . '/storage/media/' . $shareImageFile)): ?><img class="share-image-preview" src="/media/share-card?v=<?= e((string)filemtime(APP_ROOT . '/storage/media/' . $shareImageFile)) ?>" alt="Current social sharing image preview"><?php endif; ?>
            <input class="admin-input" id="share_image" name="share_image" type="file" accept="image/png,image/jpeg,image/webp">
            <span class="form-help">PNG, JPG or WebP; 600×315 minimum, 1200×630 ratio, maximum 5 MB. If no custom image is set, a GitHub-themed 1200×630 card is generated automatically using your profile photo and professional identity details.</span>
            <?php if ($shareImageFile !== ''): ?><label class="admin-checkbox"><input type="checkbox" name="remove_share_image" value="1"> Remove custom image and use the generated profile card</label><?php endif; ?>
        </div>
        <div class="admin-actions"><button class="admin-button" type="submit">Save identity & SEO</button></div>
    </form>
</section>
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
