/* ChroTrack UI behaviour.
   Plain ES5-safe JS, no build step — the asset pipeline ships pre-compiled and
   recompiling it would invalidate the SRI hashes in entrypoints.json. */
(function () {
    'use strict';

    var KEY = 'chrotrack.sidebar.collapsed';

    function buildToggle(sidebar) {
        if (document.querySelector('.ct-rail-toggle')) {
            return;
        }

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ct-rail-toggle';
        btn.setAttribute('aria-label', 'Collapse sidebar');
        btn.setAttribute('aria-expanded', 'true');
        btn.innerHTML =
            '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"' +
            ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="M9 4v16"/></svg>';

        btn.addEventListener('click', function () {
            var collapsed = document.body.classList.toggle('ct-rail-collapsed');
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            btn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            try {
                window.localStorage.setItem(KEY, collapsed ? '1' : '0');
            } catch (e) { /* private mode — state just won't persist */ }
        });

        /* Placed straight after the sidebar, not inside it: the sidebar carries
           a backdrop-filter, which makes it the containing block for fixed
           descendants, so a button inside it scrolls away with the nav on short
           windows. As the sidebar's next sibling it escapes that containing
           block but still lands right after the nav in tab order. */
        sidebar.insertAdjacentElement('afterend', btn);
    }

    function restore() {
        var collapsed = false;
        try {
            collapsed = window.localStorage.getItem(KEY) === '1';
        } catch (e) { /* ignore */ }

        if (collapsed) {
            document.body.classList.add('ct-rail-collapsed');
        }
    }


    /* ------------------------------------------------ theme switch ------- */

    var THEME_KEY = 'chrotrack.theme';

    var SUN = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor"' +
        ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4' +
        'M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';

    var MOON = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor"' +
        ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';

    function currentTheme() {
        return document.body.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
    }

    function applyTheme(theme, btn) {
        document.body.setAttribute('data-bs-theme', theme);

        // Tabler pins the sidebar and topbar to their own theme; keep them in step
        var scoped = document.querySelectorAll('.navbar-vertical[data-bs-theme], header.navbar[data-bs-theme]');
        for (var i = 0; i < scoped.length; i++) {
            scoped[i].setAttribute('data-bs-theme', theme);
        }

        if (btn) {
            btn.innerHTML = theme === 'dark' ? SUN : MOON;
            btn.setAttribute('aria-label', theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
            btn.setAttribute('title', btn.getAttribute('aria-label'));
        }
    }

    function buildThemeSwitch() {
        var bar = document.querySelector('header.navbar .navbar-nav')
            || document.querySelector('header.navbar');
        if (!bar || document.querySelector('.ct-theme-switch')) {
            return;
        }

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ct-icon-btn ct-theme-switch';

        var stored = null;
        try { stored = window.localStorage.getItem(THEME_KEY); } catch (e) { /* ignore */ }

        applyTheme(stored || currentTheme(), btn);

        btn.addEventListener('click', function () {
            var next = currentTheme() === 'dark' ? 'light' : 'dark';
            applyTheme(next, btn);
            try { window.localStorage.setItem(THEME_KEY, next); } catch (e) { /* ignore */ }
        });

        bar.insertBefore(btn, bar.firstChild);
    }


    /* --------------------------------------------- user chip ------------- */

    var CHEVRON = '<svg class="ct-chevron" viewBox="0 0 24 24" width="15" height="15" fill="none"' +
        ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' +
        ' aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';

    function buildUserChip() {
        var link = document.querySelector('header.navbar .nav-item.dropdown > .nav-link[data-bs-toggle="dropdown"]');
        if (!link || link.querySelector('.ct-chevron')) {
            return;
        }

        var name = document.body.getAttribute('data-user-name') || '';
        var mail = document.body.getAttribute('data-user-email') || '';

        // replace the theme's loose name text with a two-line block, as in the
        // reference: display name over account email
        var textNodes = [];
        for (var i = 0; i < link.childNodes.length; i++) {
            var n = link.childNodes[i];
            var isAvatar = n.nodeType === 1 && n.classList && n.classList.contains('avatar');
            if (!isAvatar) { textNodes.push(n); }
        }
        for (var j = 0; j < textNodes.length; j++) { link.removeChild(textNodes[j]); }

        if (name) {
            var meta = document.createElement('span');
            meta.className = 'ct-user-meta';

            var nameEl = document.createElement('span');
            nameEl.className = 'ct-user-name';
            nameEl.textContent = name;
            meta.appendChild(nameEl);

            // only render the second line when there is actually an address
            if (mail) {
                var mailEl = document.createElement('span');
                mailEl.className = 'ct-user-mail';
                mailEl.textContent = mail;
                meta.appendChild(mailEl);
            }

            link.appendChild(meta);
        }

        link.insertAdjacentHTML('beforeend', CHEVRON);
    }

    function init() {
        var sidebar = document.querySelector('.navbar-vertical');
        if (!sidebar) {
            buildThemeSwitch();
            return;
        }
        restore();
        buildToggle(sidebar);
        buildThemeSwitch();
        buildUserChip();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
