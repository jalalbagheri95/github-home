<?php
$pinnedRepositories = is_array($pinnedRepositories ?? null) ? $pinnedRepositories : null;
$contributions = is_array($contributions ?? null) ? $contributions : null;
?>
<section class="readme-panel markdown-body">
    <?php if (!empty($readmeHtml)): ?>
        <?= $readmeHtml ?>
    <?php else: ?>
        <p class="muted">Profile README is not available.</p>
    <?php endif; ?>
</section>

<section class="content-section pinned-section">
    <div class="section-heading">
        <h2>Pinned repositories</h2>
        <a href="/repositories">View all repositories</a>
    </div>
    <?php if ($pinnedRepositories !== null): ?>
        <?php if ($pinnedRepositories !== []): ?>
            <div class="repo-grid">
                <?php foreach ($pinnedRepositories as $repo): ?>
                    <?php if (!is_array($repo) || empty($repo['name'])) continue; ?>
                    <article class="repo-card">
                        <div class="repo-card-title">
                            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.5 1.75A1.75 1.75 0 0 1 4.25 0h8A1.75 1.75 0 0 1 14 1.75v12.5A1.75 1.75 0 0 1 12.25 16h-8A1.75 1.75 0 0 1 2.5 14.25Zm1.75-.25a.25.25 0 0 0-.25.25v12.5c0 .14.11.25.25.25H5V1.5Zm2.25 0v13h5.75a.25.25 0 0 0 .25-.25V1.75a.25.25 0 0 0-.25-.25Z"/></svg>
                            <a href="<?= e($repo['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"><?= e($repo['name']) ?></a>
                            <span class="visibility-pill">Public</span>
                        </div>
                        <p><?= e($repo['description'] ?? '') ?></p>
                        <div class="repo-meta">
                            <?php if (!empty($repo['primaryLanguage']['name'])): ?>
                                <span class="language"><i style="background-color:<?= e(preg_match('/^#[0-9a-fA-F]{6}$/', (string)($repo['primaryLanguage']['color'] ?? '')) ? $repo['primaryLanguage']['color'] : '#8b949e') ?>"></i><?= e($repo['primaryLanguage']['name']) ?></span>
                            <?php endif; ?>
                            <span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1.5 9.9 5.4l4.3.6-3.1 3 .7 4.3L8 11.3l-3.8 2 .7-4.3-3.1-3 4.3-.6Z"/></svg><?= number_format((int)($repo['stargazerCount'] ?? 0)) ?></span>
                            <span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M5.5 2.25a2.25 2.25 0 1 0-2.12 2.24v3.02a3.25 3.25 0 0 0 3.25 3.25h2.74a.75.75 0 0 0 0-1.5H6.63a1.75 1.75 0 0 1-1.75-1.75V4.49A2.25 2.25 0 0 0 5.5 2.25Zm-2.25.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Zm7.25-3a2.25 2.25 0 1 0 2.12 2.99v1.76a1.75 1.75 0 0 1-1.75 1.75H8.5a.75.75 0 0 0 0 1.5h2.37a3.25 3.25 0 0 0 3.25-3.25V3a2.25 2.25 0 0 0-3.62-1.8Z"/></svg><?= number_format((int)($repo['forkCount'] ?? 0)) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty-state">No repositories are pinned to this GitHub profile yet. Pin up to six repositories on GitHub to show them here.</p>
        <?php endif; ?>
    <?php else: ?>
        <div class="notice-box">
            <strong>Pinned repositories need a GitHub token.</strong>
            <p>Configure a GitHub token in <a href="/panel/github">Admin → GitHub settings</a> to load pinned repositories and the contribution calendar. If a token is already saved, check its permissions and the application logs. Public profile and repositories continue to work without GraphQL.</p>
        </div>
    <?php endif; ?>
</section>

<section class="content-section contributions-section">
    <div class="section-heading">
        <h2>Contributions</h2>
        <?php if ($contributions !== null): ?>
            <div class="contribution-controls">
                <span class="muted"><?= number_format((int)($contributions['totalContributions'] ?? 0)) ?> contributions in <?= (int)$selectedContributionYear ?></span>
                <form method="get" action="/" class="contribution-year-form">
                    <label class="visually-hidden" for="contribution-year">Contribution year</label>
                    <select id="contribution-year" name="year" onchange="this.form.submit()">
                        <?php for ($year = (int)date('Y'); $year >= (int)date('Y') - 4; $year--): ?>
                            <option value="<?= $year ?>"<?= (int)$selectedContributionYear === $year ? ' selected' : '' ?>><?= $year ?></option>
                        <?php endfor; ?>
                    </select>
                </form>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($contributions !== null && !empty($contributions['weeks'])): ?>
        <div class="contribution-card">
            <div class="contribution-scroll">
                <div class="contribution-months" style="--week-count:<?= count($contributions['weeks']) ?>" aria-hidden="true">
                    <?php
                    $lastMonth = '';
                    $monthLabels = [];
                    foreach ($contributions['weeks'] as $week) {
                        $firstDay = $week['contributionDays'][0]['date'] ?? '';
                        $month = $firstDay !== '' ? date('M', strtotime($firstDay)) : '';
                        $monthLabels[] = ($month !== '' && $month !== $lastMonth) ? $month : '';
                        if ($month !== '') $lastMonth = $month;
                    }
                    foreach ($monthLabels as $label): ?><span><?= e($label) ?></span><?php endforeach; ?>
                </div>
                <div class="contribution-grid" style="--week-count:<?= count($contributions['weeks']) ?>" role="img" aria-label="Contribution activity for <?= (int)$selectedContributionYear ?>">
                    <?php foreach ($contributions['weeks'] as $week): ?>
                        <div class="contribution-week">
                            <?php foreach (($week['contributionDays'] ?? []) as $day): ?>
                                <?php
                                $count = (int)($day['contributionCount'] ?? 0);
                                $color = (string)($day['color'] ?? '#151b23');
                                if ($count > 0 && !preg_match('/^#[0-9a-fA-F]{6}$/', $color)) $color = '#39d353';
                                $date = (string)($day['date'] ?? '');
                                ?>
                                <span class="contribution-day<?= $count === 0 ? ' contribution-day--empty' : '' ?>" <?= $count > 0 ? 'style="background-color:' . e($color) . '"' : '' ?> title="<?= e(number_format($count) . ' contributions on ' . $date) ?>"></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="contribution-legend"><span>Less</span><i class="level-0"></i><i class="level-1"></i><i class="level-2"></i><i class="level-3"></i><i class="level-4"></i><span>More</span></div>
        </div>
    <?php else: ?>
        <div class="notice-box"><p>Contribution activity is not available. Configure a GitHub token in the admin panel to request it through the GraphQL API.</p></div>
    <?php endif; ?>
</section>
