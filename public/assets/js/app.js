/* Shared dashboard/public behaviour. No inline scripts (CSP: script-src 'self'). */
(function () {
    'use strict';

    // The QR library is fetched from next to this file, only when first needed.
    var qrLibraryUrl = document.currentScript ? document.currentScript.src.replace(/app\.js.*$/, 'vendor/qrcode.js') : '/assets/js/vendor/qrcode.js';
    var qrLibrary = null;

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
        // Inside an open modal dialog everything outside it cannot be focused.
        var parent = document.querySelector('dialog[open]') || document.body;
        parent.appendChild(area);
        area.select();
        var ok = document.execCommand('copy');
        parent.removeChild(area);
        return ok ? Promise.resolve() : Promise.reject(new Error('copy failed'));
    }

    function loadQr() {
        if (window.qrcode) {
            return Promise.resolve();
        }
        qrLibrary = qrLibrary || new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = qrLibraryUrl;
            script.onload = resolve;
            script.onerror = function () {
                qrLibrary = null;
                reject(new Error('qr library'));
            };
            document.head.appendChild(script);
        });
        return qrLibrary;
    }

    /** Dark modules of a QR code as [row, column] pairs, with a 4-module quiet zone. */
    function qrModules(text) {
        var qr = window.qrcode(0, 'M');
        qr.addData(text);
        qr.make();
        var count = qr.getModuleCount();
        var modules = [];
        for (var row = 0; row < count; row++) {
            for (var column = 0; column < count; column++) {
                if (qr.isDark(row, column)) {
                    modules.push([row + 4, column + 4]);
                }
            }
        }
        return { size: count + 8, dark: modules };
    }

    /** @param size CSS length for the preview, pixels for the downloaded file. */
    function qrSvg(text, size) {
        var code = qrModules(text);
        var path = code.dark.map(function (module) { return 'M' + module[1] + ' ' + module[0] + 'h1v1h-1z'; }).join('');
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + code.size + ' ' + code.size + '" width="' + size + '" height="' + size + '" shape-rendering="crispEdges">'
            + '<rect width="' + code.size + '" height="' + code.size + '" fill="#fff"/><path d="' + path + '" fill="#000"/></svg>';
    }

    function save(blob, name) {
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
    }

    function downloadQr(url, format) {
        var name = 'qr-' + (url.replace(/[?#].*$/, '').replace(/\/+$/, '').split('/').pop() || 'bioz') + '.' + format;
        loadQr().then(function () {
            if (format === 'svg') {
                save(new Blob([qrSvg(url, 1024)], { type: 'image/svg+xml' }), name);
                return;
            }
            var code = qrModules(url);
            var scale = Math.ceil(1024 / code.size);
            var canvas = document.createElement('canvas');
            canvas.width = canvas.height = code.size * scale;
            var context = canvas.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.fillStyle = '#000';
            code.dark.forEach(function (module) {
                context.fillRect(module[1] * scale, module[0] * scale, scale, scale);
            });
            canvas.toBlob(function (blob) { save(blob, name); }, 'image/png');
        });
    }

    function openShare(url, title) {
        var dialog = document.querySelector('[data-share-dialog]');
        if (!dialog || typeof dialog.showModal !== 'function') {
            window.prompt('Salin link ini:', url);
            return;
        }
        dialog.setAttribute('data-url', url);
        dialog.setAttribute('data-title', title || '');
        dialog.querySelector('[data-share-heading]').textContent = title || 'Bagikan';
        dialog.querySelector('[data-share-url]').textContent = url.replace(/^https?:\/\//, '');
        var copy = dialog.querySelector('[data-share-copy]');
        copy.setAttribute('data-copy', url);
        dialog.querySelector('[data-share-native]').hidden = !navigator.share;
        var box = dialog.querySelector('[data-share-qr]');
        box.textContent = 'Membuat QR…';
        dialog.showModal();
        loadQr().then(function () {
            if (dialog.getAttribute('data-url') === url) {
                box.innerHTML = qrSvg(url, '100%');
            }
        }, function () {
            box.textContent = 'QR gagal dimuat.';
        });
    }

    document.addEventListener('click', function (event) {
        // A click on the backdrop of the share dialog closes it.
        if (event.target.matches('[data-share-dialog]')) {
            event.target.close();
            return;
        }
        var target = event.target.closest('[data-theme-toggle], [data-dismiss], [data-sidebar-toggle], [data-sidebar-backdrop], [data-copy], [data-share], [data-share-native], [data-share-download]');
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
            copyText(target.getAttribute('data-copy')).then(function () {
                // Keep the original content, including its icon.
                target.biozLabel = target.biozLabel || target.innerHTML;
                target.textContent = 'Tersalin';
                clearTimeout(target.biozTimer);
                target.biozTimer = setTimeout(function () { target.innerHTML = target.biozLabel; }, 1500);
            }, function () {
                window.prompt('Salin teks ini:', target.getAttribute('data-copy'));
            });
        } else if (target.hasAttribute('data-share')) {
            openShare(target.getAttribute('data-share'), target.getAttribute('data-share-title'));
        } else {
            var dialog = target.closest('[data-share-dialog]');
            var url = dialog.getAttribute('data-url');
            if (target.hasAttribute('data-share-native')) {
                navigator.share({ title: dialog.getAttribute('data-title'), url: url }).catch(function () {});
            } else {
                downloadQr(url, target.getAttribute('data-share-download'));
            }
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
