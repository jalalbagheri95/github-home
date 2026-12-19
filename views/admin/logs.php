<section class="admin-card">
    <h2>Application logs</h2>
    <p>Logs are readable here and downloadable for troubleshooting. Log contents are intentionally read-only to preserve the diagnostic record.</p>
    <div class="admin-actions">
        <a class="admin-button admin-button--secondary" href="/panel/logs?file=app.log">Application log</a>
        <a class="admin-button admin-button--secondary" href="/panel/logs?file=php-error.log">PHP error log</a>
        <a class="admin-button admin-button--secondary" href="/panel/logs?download=<?= e($selectedLog) ?>">Download <?= e($selectedLog) ?></a>
    </div>
    <div class="log-meta"><span>File: <?= e($selectedLog) ?></span><span>Size: <?= e(number_format((int)$logSize)) ?> bytes</span><span>Last modified: <?= $logModified ? e(date('Y-m-d H:i:s', $logModified)) : 'Not created' ?></span></div>
    <pre class="log-viewer"><?= e($logContent !== '' ? $logContent : 'No log entries.') ?></pre>
    <form method="post" action="/panel/logs" class="admin-actions js-confirm-clear">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="clear_log">
        <input type="hidden" name="log_file" value="<?= e($selectedLog) ?>">
        <button class="admin-button admin-button--danger" type="submit">Clear current log file</button>
    </form>
</section>
