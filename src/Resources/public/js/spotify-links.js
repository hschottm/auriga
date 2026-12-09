(() => {
    'use strict';
    const key = 'auriga.spotifyLinks';
    let enabled = false;
    try { enabled = localStorage.getItem(key) === '1'; } catch (_) { /* Storage is optional. */ }

    function render() {
        document.querySelectorAll('.auriga-spotify-link').forEach(link => { link.hidden = !enabled; });
        document.querySelectorAll('[data-auriga-spotify-toggle]').forEach(input => { input.checked = enabled; });
        document.querySelectorAll('.auriga-spotify-preference').forEach(control => {
            control.hidden = !control.parentElement.querySelector('.auriga-spotify-link');
        });
    }
    document.addEventListener('change', event => {
        if (!event.target.matches('[data-auriga-spotify-toggle]')) return;
        enabled = event.target.checked;
        try { localStorage.setItem(key, enabled ? '1' : '0'); } catch (_) { /* Keep working in this page. */ }
        render();
    });
    window.addEventListener('storage', event => {
        if (event.key === key || event.key === null) {
            enabled = event.key === key && event.newValue === '1';
            render();
        }
    });
    window.addEventListener('pageshow', () => {
        try { enabled = localStorage.getItem(key) === '1'; } catch (_) { /* Keep current preference. */ }
        render();
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', render);
    else render();
})();
