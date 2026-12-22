/* Shared dashboard/public behaviour. No inline scripts (CSP: script-src 'self'). */
(function () {
    'use strict';

    function toggleSidebar(open) {
        var sidebar = document.getElementById('sidebar');
        var backdrop = document.querySelector('[data-sidebar-backdrop]');
        if (!sidebar) {
            return;
        }
        var show = typeof open === 'boolean' ? open : sidebar.classList.contains('-translate-x-full');
        sidebar.classList.toggle('-translate-x-full', !show);
        if (backdrop) {
            backdrop.classList.toggle('hidden', !show);
        }
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () { return fallbackCopy(text); });
        }
        return fallbackCopy(text);
    }

    function fallbackCopy(text) {
        var area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        var ok = document.execCommand('copy');
        document.body.removeChild(area);
        return ok ? Promise.resolve() : Promise.reject(new Error('copy failed'));
    }

    document.addEventListener('click', function (event) {
        var target = event.target.closest('[data-theme-toggle], [data-dismiss], [data-sidebar-toggle], [data-sidebar-backdrop], [data-copy]');
        if (!target) {
            return;
        }
        if (target.hasAttribute('data-theme-toggle')) {
            var mode = window.biozTheme.cycle();
            target.title = 'Tema: ' + (mode === 'light' ? 'terang' : mode === 'dark' ? 'gelap' : 'ikuti perangkat');
        } else if (target.hasAttribute('data-dismiss')) {
            var alert = target.closest('.alert');
            if (alert) {
                alert.remove();
            }
        } else if (target.hasAttribute('data-sidebar-toggle')) {
            toggleSidebar();
        } else if (target.hasAttribute('data-sidebar-backdrop')) {
            toggleSidebar(false);
        } else if (target.hasAttribute('data-copy')) {
            var label = target.getAttribute('data-copy-label') || target.textContent;
            target.setAttribute('data-copy-label', label);
            copyText(target.getAttribute('data-copy')).then(function () {
                target.textContent = 'Tersalin';
                setTimeout(function () { target.textContent = label; }, 1500);
            }, function () {
                window.prompt('Salin teks ini:', target.getAttribute('data-copy'));
            });
        }
    });

    // Two-step confirmation: first submit arms the button, second one submits.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var message = form.getAttribute('data-confirm');
        if (!message) {
            return;
        }
        var button = event.submitter || form.querySelector('button:not([type="button"])');
        if (!button || button.getAttribute('data-armed') === '1') {
            return;
        }
        event.preventDefault();
        var original = button.innerHTML;
        button.setAttribute('data-armed', '1');
        button.textContent = message + ' Klik lagi';
        setTimeout(function () {
            button.removeAttribute('data-armed');
            button.innerHTML = original;
        }, 4000);
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-autosubmit]') && event.target.form) {
            event.target.form.submit();
        }
    });
})();
