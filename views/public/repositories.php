<?php
$repositories = is_array($repositories ?? null) ? $repositories : [];
?>
<section class="repositories-page">
    <div class="repo-toolbar">
        <div class="repo-search-wrap">
            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M10.68 11.74a6 6 0 1 1 1.06-1.06l3.06 3.06-1.06 1.06ZM11.5 6a4.5 4.5 0 1 0-9 0 4.5 4.5 0 0 0 9 0Z"/></svg>
            <input type="search" id="repo-search" placeholder="Find a repository…" autocomplete="off" aria-label="Search repositories">
        </div>
        <span class="repo-total"><?= count($repositories) ?> public repositories</span>
    </div>
    <div class="repo-list" id="repo-list">
        <?php foreach ($repositories as $repo): ?>
            <?php if (!is_array($repo) || empty($repo['name'])) continue; ?>
            <article class="repository-row" data-repo-name="<?= e(strtolower((string)$repo['name'])) ?>" data-repo-description="<?= e(strtolower((string)($repo['description'] ?? ''))) ?>">
                <div class="repository-main">
                    <h2><a href="<?= e($repo['html_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"><?= e($repo['name']) ?></a></h2>
                    <?php if (!empty($repo['description'])): ?><p><?= e($repo['description']) ?></p><?php endif; ?>
                    <div class="repo-meta">
                        <?php if (!empty($repo['language'])): ?><span class="language"><i style="background-color:#8b949e"></i><?= e($repo['language']) ?></span><?php endif; ?>
                        <span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1.5 9.9 5.4l4.3.6-3.1 3 .7 4.3L8 11.3l-3.8 2 .7-4.3-3.1-3 4.3-.6Z"/></svg><?= number_format((int)($repo['stargazers_count'] ?? 0)) ?></span>
                        <span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M5.5 2.25a2.25 2.25 0 1 0-2.12 2.24v3.02a3.25 3.25 0 0 0 3.25 3.25h2.74a.75.75 0 0 0 0-1.5H6.63a1.75 1.75 0 0 1-1.75-1.75V4.49A2.25 2.25 0 0 0 5.5 2.25Zm-2.25.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Zm7.25-3a2.25 2.25 0 1 0 2.12 2.99v1.76a1.75 1.75 0 0 1-1.75 1.75H8.5a.75.75 0 0 0 0 1.5h2.37a3.25 3.25 0 0 0 3.25-3.25V3a2.25 2.25 0 0 0-3.62-1.8Z"/></svg><?= number_format((int)($repo['forks_count'] ?? 0)) ?></span>
                        <span>Updated <?= e(date('M j, Y', strtotime((string)($repo['updated_at'] ?? 'now')))) ?></span>
                        <?php if (!empty($repo['fork'])): ?><span>Fork</span><?php endif; ?>
                        <?php if (!empty($repo['archived'])): ?><span>Archived</span><?php endif; ?>
                    </div>
                </div>
                <div class="repository-actions">
                    <span class="visibility-pill">Public</span>
                    <a class="star-button" href="<?= e($repo['html_url'] ?? '#') ?>/stargazers" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1.5 9.9 5.4l4.3.6-3.1 3 .7 4.3L8 11.3l-3.8 2 .7-4.3-3.1-3 4.3-.6Z"/></svg> Star</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="empty-state" id="repo-no-results" hidden>No repositories match your search.</p>
</section>
