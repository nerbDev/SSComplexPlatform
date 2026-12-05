/* SSComplexPlatform - global loader (no dependencies)
 *
 * Speed rules
 *   - Nothing is shown unless a process takes longer than SHOW_DELAY.
 *   - Once shown, it stays at least MIN_VISIBLE so it never "flashes".
 *
 * Covered automatically
 *   - Link clicks (same site)          - Form submits
 *   - fetch() POST/PUT/PATCH/DELETE    - (GET fetch is skipped: live lookups)
 *
 * Opt out : add  data-no-loader  to a link, button or form (or a parent).
 * Opt in  : fetch(url, { loader: true })  to show it for a GET request.
 * Manual  : AppLoader.start();  AppLoader.stop();  AppLoader.wrap(promise)
 */
(function () {
    'use strict';
    if (window.AppLoader) return;

    var SHOW_DELAY   = 250;    // ms before the loader may appear
    var MIN_VISIBLE  = 450;    // ms it stays once shown
    var NAV_FAILSAFE = 12000;  // ms: hide if a "navigation" never happened (e.g. file download)

    var overlay = document.getElementById('appLoader');
    if (!overlay) return;

    var pending = 0, visible = false, shownAt = 0;
    var showTimer = null, hideTimer = null, navTimer = null;
    var busyButtons = [];
    var lastBtn = null, lastBtnAt = 0;

    var FILE_RE   = /\.(pdf|zip|rar|7z|xlsx?|docx?|pptx?|csv|png|jpe?g|gif|webp|svg|mp3|mp4)$/i;
    var ACTION_RE = /\/(download|print|export|pdf)(\/|$)/i;

    function clearButtons() {
        busyButtons.forEach(function (b) { b.classList.remove('al-busy', 'al-spin'); });
        busyButtons = [];
    }

    function show() {
        showTimer = null;
        if (pending === 0) return;
        clearTimeout(hideTimer); hideTimer = null;
        visible = true;
        shownAt = Date.now();
        overlay.classList.add('is-active');
        overlay.setAttribute('aria-hidden', 'false');
        busyButtons.forEach(function (b) { b.classList.add('al-spin'); });
    }

    function hide() {
        hideTimer = null;
        visible = false;
        overlay.classList.remove('is-active');
        overlay.setAttribute('aria-hidden', 'true');
        clearButtons();
    }

    function start(btn) {
        pending++;
        if (btn && btn.classList) {
            btn.classList.add('al-busy');
            busyButtons.push(btn);
            if (visible) btn.classList.add('al-spin');
        }
        if (visible) { clearTimeout(hideTimer); hideTimer = null; return; }
        if (!showTimer) showTimer = setTimeout(show, SHOW_DELAY);
    }

    function stop() {
        pending = Math.max(0, pending - 1);
        if (pending > 0) return;
        clearTimeout(showTimer); showTimer = null;
        if (visible) {
            clearTimeout(hideTimer);
            hideTimer = setTimeout(hide, Math.max(0, MIN_VISIBLE - (Date.now() - shownAt)));
        } else {
            clearButtons();            // finished fast: nothing was ever shown
        }
    }

    function reset() {
        pending = 0;
        clearTimeout(showTimer); clearTimeout(hideTimer); clearTimeout(navTimer);
        showTimer = hideTimer = navTimer = null;
        hide();
    }

    // page change: the browser unloads us, so only a failsafe is needed
    function startNav(btn) {
        start(btn);
        clearTimeout(navTimer);
        navTimer = setTimeout(reset, NAV_FAILSAFE);
    }

    /* remember the last clicked button so fetch() calls can spin it too */
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('button, .btn, input[type="submit"]');
        if (b) { lastBtn = b; lastBtnAt = Date.now(); }
    }, true);

    /* ---------- links ---------- */
    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest && e.target.closest('a[href]');
        if (!a || a.hasAttribute('download') || a.closest('[data-no-loader]')) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-toggle')) return;

        var raw = a.getAttribute('href');
        if (!raw || raw.charAt(0) === '#') return;

        var url;
        try { url = new URL(a.href, location.href); } catch (_) { return; }
        if (url.protocol !== 'http:' && url.protocol !== 'https:') return;
        if (url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
        if (FILE_RE.test(url.pathname) || ACTION_RE.test(url.pathname)) return;

        // wait one tick: a later handler may still cancel the click
        setTimeout(function () { if (!e.defaultPrevented) startNav(null); }, 0);
    });

    /* ---------- forms ---------- */
    document.addEventListener('submit', function (e) {
        var f = e.target, btn = e.submitter || null;
        if (!f || f.tagName !== 'FORM' || f.closest('[data-no-loader]')) return;
        if (btn && btn.closest('[data-no-loader]')) return;
        if ((f.getAttribute('method') || '').toLowerCase() === 'dialog') return;

        var target = (btn && btn.getAttribute('formtarget')) || f.target;
        if (target && target !== '_self') return;

        try {
            var path = new URL(f.action || location.href, location.href).pathname;
            if (ACTION_RE.test(path)) return;
        } catch (_) {}

        setTimeout(function () { if (!e.defaultPrevented) startNav(btn); }, 0);
    });

    /* ---------- fetch ---------- */
    if (window.fetch) {
        var nativeFetch = window.fetch;
        window.fetch = function (input, init) {
            var method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
            var forced = init && init.loader;
            var track  = forced === undefined ? (method !== 'GET' && method !== 'HEAD') : !!forced;
            if (!track) return nativeFetch.apply(this, arguments);

            var btn = (lastBtn && Date.now() - lastBtnAt < 800) ? lastBtn : null;
            start(btn);
            var p;
            try { p = nativeFetch.apply(this, arguments); } catch (err) { stop(); throw err; }
            return p.then(
                function (res) { stop(); return res; },
                function (err) { stop(); throw err; }
            );
        };
    }

    /* back/forward cache: never come back to a stuck loader */
    window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); });

    window.AppLoader = {
        start: function () { start(null); },
        stop:  stop,
        reset: reset,
        wrap:  function (promise) {
            start(null);
            return Promise.resolve(promise).then(
                function (v) { stop(); return v; },
                function (e) { stop(); throw e; }
            );
        }
    };
})();