(function (root, factory) {
    const api = factory();
    root.LMMSRiskIndicatorModal = api;
    if (typeof module === 'object' && module.exports) module.exports = api;
    if (root.document) api.mount(root.document, root);
})(typeof window !== 'undefined' ? window : globalThis, function () {
    'use strict';
    function createLoader(options) {
        let serial = 0, pending = null, opener = null;
        return {
            async open(button) {
                const request = ++serial;
                if (pending) pending.abort();
                if (opener) opener.setAttribute('aria-expanded', 'false');
                pending = new AbortController();
                opener = button;
                opener.setAttribute('aria-expanded', 'true');
                options.loading(button.href);
                options.show();
                try {
                    const response = await options.fetch(button.dataset.indicatorsUrl, {
                        method: 'GET', credentials: 'same-origin', cache: 'no-store', signal: pending.signal,
                        headers: {Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest'}
                    });
                    if (!response.ok || response.redirected || !(response.headers.get('Content-Type') || '').includes('text/html')) throw new Error('Unavailable');
                    const html = await response.text();
                    if (request === serial) options.loaded(html);
                } catch (error) {
                    if (request === serial && error.name !== 'AbortError') options.failed();
                }
            },
            close() {
                ++serial;
                if (pending) pending.abort();
                pending = null;
                options.clear();
                if (opener) {
                    opener.setAttribute('aria-expanded', 'false');
                    if (opener.isConnected) opener.focus();
                }
                opener = null;
            }
        };
    }
    function mount(doc, win) {
        function init() {
            const content = doc.getElementById('risk-indicator-content');
            if (!content) return;
            const body = doc.getElementById('risk-indicator-body');
            const message = doc.getElementById('risk-indicator-message');
            const fallback = doc.getElementById('risk-indicator-fallback');
            const loader = createLoader({
                fetch: win.fetch.bind(win),
                loading(url) {
                    content.replaceChildren(); fallback.href = url;
                    message.textContent = 'Loading current indicators…'; body.setAttribute('aria-busy', 'true');
                    body.scrollTop = 0;
                },
                show() { win.dispatchEvent(new CustomEvent('open-modal', {detail: 'risk-indicators'})); },
                loaded(html) { content.innerHTML = html; message.textContent = ''; body.setAttribute('aria-busy', 'false'); },
                failed() { message.textContent = 'Indicators could not be loaded. Try again or open the dedicated indicators page.'; body.setAttribute('aria-busy', 'false'); },
                clear() { content.replaceChildren(); message.textContent = ''; fallback.href = '#'; body.setAttribute('aria-busy', 'false'); }
            });
            doc.addEventListener('click', function (event) {
                const button = event.target.closest('[data-risk-indicators]');
                if (!button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                // Keep normal navigation as a fallback if Alpine is unavailable.
                if (!win.Alpine) return;
                event.preventDefault();
                loader.open(button);
            });
            win.addEventListener('risk-indicator-closed', () => loader.close());
            win.addEventListener('pagehide', () => loader.close());
        }
        if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', init, {once: true});
        else init();
    }
    return {createLoader, mount};
});
