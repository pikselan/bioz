/* Loaded synchronously in <head> so the correct theme applies before first paint. */
(function () {
    'use strict';
    var KEY = 'bioz-theme';
    var root = document.documentElement;
    var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    var memory = 'system'; // fallback when storage is blocked

    function read() {
        try {
            var value = window.localStorage.getItem(KEY);
            return value === 'light' || value === 'dark' ? value : 'system';
        } catch (error) {
            return memory;
        }
    }

    function write(mode) {
        memory = mode;
        try {
            if (mode === 'system') {
                window.localStorage.removeItem(KEY);
            } else {
                window.localStorage.setItem(KEY, mode);
            }
        } catch (error) { /* storage unavailable */ }
    }

    function apply(mode) {
        var dark = mode === 'dark' || (mode === 'system' && !!media && media.matches);
        // Bio pages with a fixed theme set data-theme-lock="light|dark".
        var lock = root.getAttribute('data-theme-lock');
        if (lock) {
            dark = lock === 'dark';
        }
        root.classList.toggle('dark', dark);
        root.setAttribute('data-theme-mode', mode);
    }

    apply(read());
    if (media && media.addEventListener) {
        media.addEventListener('change', function () { apply(read()); });
    }

    window.biozTheme = {
        cycle: function () {
            var order = ['light', 'dark', 'system'];
            var next = order[(order.indexOf(read()) + 1) % order.length];
            write(next);
            apply(next);
            return next;
        }
    };
})();
