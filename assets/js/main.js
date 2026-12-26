(() => {
    'use strict';

    const yearSelect = document.getElementById('contribution-year');
    if (yearSelect) {
        yearSelect.addEventListener('change', () => {
            const form = yearSelect.form;
            if (form) form.requestSubmit();
        });
    }

    const timeNode = document.getElementById('visitor-timezone');
    if (timeNode) {
        try {
            const now = new Date();
            const zone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'Local time';
            const time = new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit' }).format(now);
            timeNode.textContent = `${time} (${zone})`;
            timeNode.title = `Your local time zone: ${zone}`;
        } catch (_) {
            timeNode.textContent = 'Local time';
        }
    }

    const search = document.getElementById('repo-search');
    const list = document.getElementById('repo-list');
    const empty = document.getElementById('repo-no-results');
    if (search && list) {
        const rows = Array.from(list.querySelectorAll('.repository-row'));
        search.addEventListener('input', () => {
            const query = search.value.trim().toLowerCase();
            let visible = 0;
            rows.forEach((row) => {
                const haystack = `${row.dataset.repoName || ''} ${row.dataset.repoDescription || ''}`;
                const matches = haystack.includes(query);
                row.hidden = !matches;
                if (matches) visible += 1;
            });
            if (empty) empty.hidden = visible !== 0;
        });
    }
})();
