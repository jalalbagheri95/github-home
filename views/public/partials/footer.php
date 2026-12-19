<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-left">
            <a class="footer-github" href="https://github.com" target="_blank" rel="noopener noreferrer" aria-label="GitHub">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 .9a11.1 11.1 0 0 0-3.51 21.63c.56.1.76-.24.76-.54v-2.1c-3.1.67-3.76-1.32-3.76-1.32-.5-1.28-1.23-1.62-1.23-1.62-1.01-.69.08-.68.08-.68 1.12.08 1.71 1.15 1.71 1.15 1 .1 1.53-.76 1.82-1.3.1-.71.39-1.2.71-1.48-2.48-.28-5.09-1.24-5.09-5.52 0-1.22.44-2.22 1.15-3-.12-.28-.5-1.42.11-2.96 0 0 .94-.3 3.06 1.15a10.6 10.6 0 0 1 5.57 0c2.12-1.45 3.05-1.15 3.05-1.15.61 1.54.23 2.68.12 2.96.71.78 1.14 1.78 1.14 3 0 4.29-2.61 5.23-5.1 5.51.4.35.76 1.03.76 2.08v3.28c0 .3.2.65.77.54A11.1 11.1 0 0 0 12 .9Z"/></svg>
            </a>
            <span>© <?= date('Y') ?> GitHub, Inc.</span>
            <span>© <?= date('Y') ?> <?= e($profile['name'] ?? $profile['login'] ?? 'Jim') ?></span>
        </div>
        <?php if ($socialLinks !== []): ?>
            <nav class="footer-social" aria-label="Social links">
                <?php foreach ($socialLinks as $item): ?>
                    <a href="<?= e($item['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($item['label']) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</footer>
