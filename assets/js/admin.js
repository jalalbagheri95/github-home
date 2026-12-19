(() => {
    'use strict';
    document.querySelectorAll('.js-confirm-clear').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm('Clear this log file? This cannot be undone.')) {
                event.preventDefault();
            }
        });
    });
})();
