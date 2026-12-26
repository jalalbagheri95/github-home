(() => {
    'use strict';
    document.querySelectorAll('.js-confirm-clear').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Clear this log file? This cannot be undone.')) {
                event.preventDefault();
            }
        });
    });
    document.querySelectorAll('.js-confirm-update').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const version = form.dataset.version || 'the latest release';
            if (!window.confirm(`Install ${version} now? A backup of replaced files will be created first.`)) {
                event.preventDefault();
            }
        });
    });
})();
