(function () {
    'use strict';
    const script = document.currentScript;
    const endpoint = script ? script.dataset.endpoint : '';
    if (!endpoint) return;
    let revision = null;
    let dirty = false;
    document.addEventListener('input', function () { dirty = true; });
    async function poll() {
        if (document.hidden) return;
        try {
            const response = await fetch(endpoint, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {Accept: 'application/json'}
            });
            if (!response.ok) return;
            const data = await response.json();
            if (revision === null) {
                revision = data.revision;
                return;
            }
            if (data.revision !== revision && !dirty && !document.querySelector('details[open]')) {
                location.reload();
            }
        } catch (error) {
            // A temporary polling failure must not interrupt staff workflow.
        }
    }
    setInterval(poll, 3000);
    poll();
}());
